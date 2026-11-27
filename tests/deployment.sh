#!/bin/sh
set -eu

repo=$(CDPATH='' cd -- "$(dirname -- "$0")/.." && pwd)
if [ "$#" -eq 0 ]; then
    standard=$repo
    portable=$repo
elif [ "$#" -eq 2 ]; then
    standard=$(CDPATH='' cd -- "$1" && pwd)
    portable=$(CDPATH='' cd -- "$2" && pwd)
else
    echo 'Usage: sh tests/deployment.sh [standard-build portable-build]' >&2
    exit 2
fi

workspace=$(mktemp -d)
stack="litephp-deploy-$$"
cleanup() {
    docker rm -f "$stack-nginx" "$stack-apache" "$stack-php" >/dev/null 2>&1 || true
    docker network rm "$stack" >/dev/null 2>&1 || true
    rm -r "$workspace"
}
trap cleanup EXIT
trap 'exit 1' HUP INT TERM

python3 - "$workspace" "$standard" "$portable" "$repo" <<'PYTHON'
from pathlib import Path
import shutil
import sqlite3
import sys

work, standard, portable, repo = map(Path, sys.argv[1:])
www = work / 'www'
for name, source in [('root', standard), ('crm', portable), ('apps/hrm', portable), ('portable-root', portable)]:
    dest = www / name
    if source != repo:
        shutil.copytree(source, dest)
    else:
        dest.mkdir(parents=True)
        for path in ['bootstrap.php', 'ASSETS.json', 'app', 'config', 'core', 'routes',
                     'resources', 'public', 'database', 'licenses']:
            child = source / path
            if child.is_dir():
                shutil.copytree(child, dest / path)
            elif child.is_file():
                shutil.copy2(child, dest / path)
    if name != 'root' and source == repo:
        shutil.copy2(repo / 'deployment' / 'portable' / 'public.htaccess', dest / 'public' / '.htaccess')
    if name != 'root':
        for file in ['.htaccess', 'index.php']:
            if not (dest / file).is_file():
                shutil.copy2(repo / 'deployment' / 'portable' / file, dest)
    storage = dest / 'storage'
    storage.mkdir(mode=0o777, exist_ok=True)
    storage.chmod(0o777)
    with sqlite3.connect(storage / 'app.sqlite') as connection:
        connection.executescript((dest / 'resources' / 'notes.sql').read_text())
    (storage / 'app.sqlite').chmod(0o666)
    marker = 'private deployment fixture'
    (storage / 'private.txt').write_text(marker)
    (dest / '.env').write_text(marker)
    (dest / 'public' / 'accidental.txt').write_text(marker)
    assets = dest / 'public' / 'assets'
    (assets / 'cache-fixture.abcdef0123456789.css').write_text('/* immutable fixture */')
    (assets / 'private-fixture.css').symlink_to('../../storage/private.txt')

standard_config = (repo / 'nginx.conf.example').read_text()
nested = (repo / 'deployment' / 'portable' / 'nginx.conf.example').read_text()
mounts = nested + '\n' + nested.replace('/crm', '/apps/hrm')
configs = standard_config.replace('    location / {', mounts + '\n    location / {', 1)
configs = configs.replace('/srv/litephp/public', '/srv/www/root/public')
configs = configs.replace('127.0.0.1:9000', 'php:9000')
root_portable = (repo / 'deployment' / 'portable' / 'nginx-root.conf.example').read_text()
root_portable = root_portable.replace('/srv/www/litephp', '/srv/www/portable-root')
root_portable = root_portable.replace('127.0.0.1:9000', 'php:9000')
configs += '\nserver {\n    listen 8081;\n    server_name localhost;\n' + root_portable + '\n}\n'
(work / 'nginx.conf').write_text(configs)
PYTHON

cat > "$workspace/apache.conf" <<'APACHE'
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule proxy_module modules/mod_proxy.so
LoadModule proxy_fcgi_module modules/mod_proxy_fcgi.so
ServerName localhost
Listen 81
<VirtualHost *:80>
    DocumentRoot "/srv/www/root/public"
    Alias "/crm" "/srv/www/crm"
    Alias "/apps/hrm" "/srv/www/apps/hrm"
    <Directory "/srv/www">
        Options SymLinksIfOwnerMatch
        AllowOverride FileInfo Indexes Options=Indexes,MultiViews
        Require all granted
    </Directory>
    <Files "index.php">
        SetHandler "proxy:fcgi://php:9000"
    </Files>
</VirtualHost>
<VirtualHost *:81>
    DocumentRoot "/srv/www/portable-root"
    <Directory "/srv/www/portable-root">
        Options SymLinksIfOwnerMatch
        AllowOverride FileInfo Indexes Options=Indexes,MultiViews
        Require all granted
    </Directory>
    <Files "index.php">
        SetHandler "proxy:fcgi://php:9000"
    </Files>
</VirtualHost>
APACHE

printf 'auto_prepend_file=/tmp/litephp-deployment-auth.php\n' > "$workspace/auth.ini"
docker network create "$stack" >/dev/null
docker run -d --name "$stack-php" --network "$stack" --network-alias php \
    -e LITEPHP_EXAMPLE_NOTES=1 -e LITEPHP_UI_GALLERY=1 -e LITEPHP_SECURE_COOKIES=0 \
    -v "$workspace/www:/srv/www" \
    -v "$repo/tests/deployment-auth.php:/tmp/litephp-deployment-auth.php:ro" \
    -v "$workspace/auth.ini:/usr/local/etc/php/conf.d/litephp-deployment-auth.ini:ro" php:8.2-fpm >/dev/null
docker run -d --name "$stack-nginx" --network "$stack" -p 127.0.0.1::8080 -p 127.0.0.1::8081 \
    -v "$workspace/www:/srv/www:ro" \
    -v "$workspace/nginx.conf:/etc/nginx/conf.d/default.conf:ro" nginx:alpine >/dev/null
docker run -d --name "$stack-apache" --network "$stack" -p 127.0.0.1::80 -p 127.0.0.1::81 \
    -v "$workspace/www:/srv/www:ro" \
    -v "$workspace/apache.conf:/usr/local/apache2/conf/litephp.conf:ro" \
    httpd:2.4 sh -c 'printf "\nInclude conf/litephp.conf\n" >> conf/httpd.conf && httpd-foreground' >/dev/null
docker exec "$stack-nginx" nginx -t
docker exec "$stack-apache" httpd -t

nginx_port=$(docker port "$stack-nginx" 8080 | cut -d: -f2)
apache_port=$(docker port "$stack-apache" 80 | cut -d: -f2)
nginx_root_port=$(docker port "$stack-nginx" 8081 | cut -d: -f2)
apache_root_port=$(docker port "$stack-apache" 81 | cut -d: -f2)
if ! python3 "$repo/tests/deployment.py" "$nginx_port" "$apache_port" "$nginx_root_port" "$apache_root_port"; then
    docker logs --tail 35 "$stack-nginx" >&2
    docker logs --tail 35 "$stack-apache" >&2
    docker logs --tail 35 "$stack-php" >&2
    exit 1
fi

if [ "${LITEPHP_BROWSER_VERIFY:-0}" = 1 ]; then
    node "$repo/tests/browser/release-cache.mjs" "http://127.0.0.1:$nginx_port"
fi
