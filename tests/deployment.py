import http.client
from http.cookies import SimpleCookie
import re
import sys
import time
from urllib.parse import urlencode, urlsplit


def request(port, path, method='GET', body=None, headers=None):
    connection = http.client.HTTPConnection('127.0.0.1', port, timeout=3)
    try:
        connection.request(method, path, body, headers or {})
        response = connection.getresponse()
        return response.status, response.read().decode('utf-8', 'replace'), response.headers
    finally:
        connection.close()


def wait_for_app(port):
    for _ in range(40):
        try:
            if request(port, '/')[0] == 200:
                return
        except OSError:
            pass
        time.sleep(.25)
    raise RuntimeError(f'application failed to start on port {port}')


def test_mount(server, port, mount, coexistence=True):
    prefix = mount or '/'
    status, home, _ = request(port, mount + '/')
    assert status == 200 and 'LitePHP' in home, (server, mount, status)
    assets = re.findall(r'(?:href|src)="([^"]*/assets/[^"]+)"', home)
    assert len(assets) >= 4, (server, mount, assets)
    for url in assets:
        assert url.startswith(mount + '/assets/'), (server, mount, url)
        status, _, asset_headers = request(port, url.replace('&amp;', '&').split('#', 1)[0])
        assert status == 200, (server, mount, url, status)
        filename = urlsplit(url).path
        if re.search(r'\.[a-f0-9]{16}\.[a-z0-9]+$', filename):
            assert 'immutable' in asset_headers['Cache-Control'], (server, url, asset_headers)
    status, body, headers = request(port, mount + '/assets/cache-fixture.abcdef0123456789.css')
    assert status == 200 and 'immutable fixture' in body, (server, mount, status)
    assert 'immutable' in headers['Cache-Control'], (server, mount, headers)
    assert 'text/css' in headers['Content-Type'], (server, mount, headers)

    for path in [
        '/bootstrap.php', '/config/app.php', '/public/index.php', '/public/assets/app.css',
        '/ASSETS.json', '/RELEASE.json', '/.env', '/storage/private.txt', '/%2eenv',
        '/accidental.txt', '/assets/private-fixture.css',
    ]:
        code, response, _ = request(port, mount + path)
        assert code in (400, 403, 404) and 'private deployment fixture' not in response, (server, mount, path, code)

    status, html, headers = request(port, mount + '/notes')
    assert status == 200, (server, mount, status)
    assert f'action="{mount}/notes"' in html, (server, mount)
    assert 'no-store' in headers.get('Cache-Control', ''), (server, mount, headers)
    cookie = SimpleCookie()
    cookie.load(headers['Set-Cookie'])
    assert len(cookie) == 1, (server, mount, headers)
    name, morsel = next(iter(cookie.items()))
    assert morsel['path'].rstrip('/') == prefix.rstrip('/'), (server, mount, morsel)
    session = name + '=' + morsel.value
    token = re.search(r'name="_token" value="([^"]+)"', html)[1]

    status, gallery, _ = request(port, mount + '/ui')
    assert status == 200 and f'hx-post="{mount}/ui"' in gallery, (server, mount, status, gallery[:160])
    status, _, _ = request(port, mount + '/notes', 'POST', 'title=blocked',
                            {'Content-Type': 'application/x-www-form-urlencoded', 'Cookie': session})
    assert status == 403, (server, mount, status)
    fields = {'_token': token, 'title': f'{server} scoped note at {prefix}'}
    status, _, response_headers = request(port, mount + '/notes', 'POST', urlencode(fields),
        {'Content-Type': 'application/x-www-form-urlencoded', 'Cookie': session})
    assert status == 303 and response_headers['Location'] == mount + '/notes', (server, mount, status, response_headers)
    status, html, _ = request(port, mount + '/notes', headers={'Cookie': session})
    assert status == 200 and fields['title'] in html, (server, mount, status)
    row = re.search(r'action="' + re.escape(mount) + r'/notes/(\d+)/delete"', html)[1]
    fields['title'] += ' updated'
    form_headers = {'Content-Type': 'application/x-www-form-urlencoded', 'Cookie': session}
    assert request(port, mount + '/notes/' + row, 'POST', urlencode(fields), form_headers)[0] == 303
    status, html, _ = request(port, mount + '/notes', headers={'Cookie': session})
    assert status == 200 and fields['title'] in html, (server, mount, status)
    assert request(port, mount + '/notes/' + row + '/delete', 'POST', urlencode(fields), form_headers)[0] == 303
    status, html, _ = request(port, mount + '/notes', headers={'Cookie': session})
    assert status == 200 and fields['title'] not in html, (server, mount, status)

    private = mount + '/__deployment/private'
    assert request(port, private, headers={'Cookie': session})[0] == 401
    login = mount + '/__deployment/login'
    credentials = {'_token': token, 'password': 'local test passphrase'}
    login_status, _, login_headers = request(port, login, 'POST', urlencode(credentials), form_headers)
    assert login_status == 200, (server, login, login_status)
    rotated = SimpleCookie()
    rotated.load(login_headers['Set-Cookie'])
    new_cookie = name + '=' + rotated[name].value
    assert new_cookie != session, (server, mount)
    assert rotated[name]['path'] == morsel['path']
    assert request(port, private, headers={'Cookie': session})[0] == 401
    status, body, headers = request(port, private, headers={'Cookie': new_cookie})
    assert status == 200 and 'Private test page' in body, (server, mount, status)
    assert 'no-store' in headers.get('Cache-Control', ''), (server, mount, headers)
    if coexistence:
        neighbor = '/crm' if mount != '/crm' else '/apps/hrm'
        assert request(port, neighbor + '/__deployment/private', headers={'Cookie': new_cookie})[0] == 401

    print(f'PASS {server} at {prefix}: assets, cache headers, hidden files, routed forms, CSRF, CRUD and auth')
    return name


for server, port in zip(('Nginx', 'Apache'), map(int, sys.argv[1:3])):
    wait_for_app(port)
    names = [test_mount(server, port, mount) for mount in ('', '/crm', '/apps/hrm')]
    assert len(set(names)) == len(names), (server, names)
    print(f'PASS {server}: distinct session cookie names for three applications on the same domain')

for server, port in zip(('Nginx Portable', 'Apache Portable'), map(int, sys.argv[3:5])):
    wait_for_app(port)
    test_mount(server, port, '', coexistence=False)
