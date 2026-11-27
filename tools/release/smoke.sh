#!/bin/sh
set -eu

if [ "$#" -ne 1 ]; then
    echo 'Usage: sh tools/release/smoke.sh path/to/litephp.zip' >&2
    exit 1
fi

workspace=$(mktemp -d)
identifier="litephp-zip-$$"
php_container="$identifier-php"
apache_container="$identifier-apache"
nginx_container="$identifier-nginx"

cleanup() {
    docker rm -f "$nginx_container" "$apache_container" "$php_container" >/dev/null 2>&1 || true
    docker network rm "$identifier" >/dev/null 2>&1 || true
    rm -r "$workspace"
}
trap cleanup EXIT
trap 'exit 1' HUP INT TERM

mkdir "$workspace/release"
unzip -q "$1" -d "$workspace/release"
site="$workspace/release"
mkdir "$workspace/state"
chmod 0777 "$workspace/state"
sed 's/127\.0\.0\.1:9000/php:9000/' "$site/nginx.conf.example" > "$workspace/nginx.conf"

cat > "$workspace/apache.conf" <<'APACHE'
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule proxy_module modules/mod_proxy.so
LoadModule proxy_fcgi_module modules/mod_proxy_fcgi.so
ServerName localhost
<VirtualHost *:80>
    DocumentRoot "/srv/litephp/public"
    <Directory "/srv/litephp/public">
        Options SymLinksIfOwnerMatch
        AllowOverride FileInfo Indexes Options=Indexes,MultiViews
        Require all granted
    </Directory>
    <Files "index.php">
        SetHandler "proxy:fcgi://php:9000"
    </Files>
</VirtualHost>
APACHE

docker network create "$identifier" >/dev/null
docker run -d --name "$php_container" --network "$identifier" --network-alias php \
    -e LITEPHP_STORAGE_PATH=/srv/litephp-state -v "$workspace/state:/srv/litephp-state" \
    -v "$site:/srv/litephp:ro" php:8.2-fpm >/dev/null
docker run -d --name "$nginx_container" --network "$identifier" -p 127.0.0.1::8080 \
    -v "$site/public:/srv/litephp/public:ro" \
    -v "$workspace/nginx.conf:/etc/nginx/conf.d/default.conf:ro" nginx:alpine >/dev/null
docker run -d --name "$apache_container" --network "$identifier" -p 127.0.0.1::80 \
    -v "$site/public:/srv/litephp/public:ro" \
    -v "$workspace/apache.conf:/usr/local/apache2/conf/litephp.conf:ro" \
    httpd:2.4 sh -c 'printf "\nInclude conf/litephp.conf\n" >> conf/httpd.conf && httpd-foreground' >/dev/null

nginx_port=$(docker port "$nginx_container" 8080 | cut -d: -f2)
apache_port=$(docker port "$apache_container" 80 | cut -d: -f2)
python3 - "$site" "$nginx_port" "$apache_port" <<'PYTHON'
import hashlib
import http.client
import json
from pathlib import Path
import sys
import time

site = Path(sys.argv[1])
manifest = json.loads((site / 'ASSETS.json').read_text())
assert not any((site / path).exists() for path in ('tests', 'tools', '.ai', '.env', 'skills', '.git', 'docker'))
assert sorted(p.name for p in (site / 'storage').iterdir()) == ['.gitkeep']
for path, digest in manifest['files'].items():
    assert hashlib.sha256((site / path).read_bytes()).hexdigest() == digest, path

def request(port, path):
    connection = http.client.HTTPConnection('127.0.0.1', port, timeout=3)
    try:
        connection.request('GET', path)
        response = connection.getresponse()
        return response.status, response.read(), response.getheader('Content-Type', '')
    finally:
        connection.close()

for server, port in zip(('Nginx', 'Apache'), map(int, sys.argv[2:])):
    for _ in range(40):
        try:
            status, body, _ = request(port, '/')
            if status == 200:
                break
        except OSError:
            pass
        time.sleep(.25)
    else:
        raise RuntimeError(f'{server} did not serve the landing page')
    assert b'LitePHP' in body, server
    for path in ('/ui', '/notes', '/missing', '/.env', '/bootstrap.php', '/licenses/assets/htmx.txt', '/ASSETS.json'):
        assert request(port, path)[0] == 404, (server, path)
    for path, digest in manifest['files'].items():
        if path.startswith('public/assets/'):
            status, content, mime = request(port, path[len('public'):])
            assert status == 200 and hashlib.sha256(content).hexdigest() == digest, (server, path)
            if path.endswith('.css'):
                assert 'text/css' in mime, (server, path, mime)
    print(f'PASS {server} served the clean production ZIP with exact assets and private files isolated')
PYTHON
