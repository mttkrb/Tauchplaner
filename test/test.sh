#!/bin/sh
# Testet die App in einem Unterordner mit Apache, PHP 8.5 und MariaDB 11.8 in Docker.
# Aufruf: test/test.sh            testen und wieder abbauen
#         test/test.sh behalten   danach unter http://localhost:8480/anderer-ordner/ weiterlaufen lassen
set -eu
export TZ=Europe/Berlin # wie die App, auch auf Rechnern in UTC
cd "$(dirname "$0")"
weg() { docker rm -f planer-test-web planer-test-db >/dev/null 2>&1 || true; docker network rm planer-test >/dev/null 2>&1 || true; }
weg
[ "${1:-}" = behalten ] || trap weg EXIT

docker build -q -t planer-test . >/dev/null
docker network create planer-test >/dev/null
docker run -d --name planer-test-db --network planer-test --tmpfs /var/lib/mysql -e MARIADB_ROOT_PASSWORD=nur-test \
  -e MARIADB_DATABASE=planer -e MARIADB_USER=planer -e MARIADB_PASSWORD=nur-test mariadb:11.8 >/dev/null
docker run -d --name planer-test-web --network planer-test -p 127.0.0.1:8480:80 -p 127.0.0.1:8481:81 planer-test >/dev/null
docker cp -q ../planung planer-test-web:/var/www/html/anderer-ordner
# Vereinseigene Dateien durch neutrale ersetzen, sie fehlen in einem frischen Klon.
docker exec planer-test-web sh -c 'cd /var/www/html/anderer-ordner && cp app/datenschutz.beispiel.md app/datenschutz.md && echo iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg== | base64 -d > logo.png'
docker cp -q google.php planer-test-web:/var/www/html/google.php
docker exec planer-test-web sh -c 'openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out /tmp/test.key 2>/dev/null; openssl pkey -in /tmp/test.key -pubout -out /tmp/test.pub; chmod 644 /tmp/test.key'
docker exec -i planer-test-web sh -c 'cat > /var/www/html/anderer-ordner/app/config.php' <<'PHP'
<?php
return ['verein_name' => 'Testverein', 'db_host' => 'planer-test-db', 'db_name' => 'planer', 'db_benutzer' => 'planer', 'db_passwort' => 'nur-test', 'setup_code' => 'nur-fuer-den-test-1234',
    'google_kalender_id' => 'verein@group.calendar.google.com', 'google_konto' => 'test@example.org',
    'google_schluessel' => str_replace("\n", '\n', file_get_contents('/tmp/test.key')), 'google_test_url' => 'http://localhost/google.php'];
PHP
i=0
until docker exec planer-test-db mariadb -h127.0.0.1 -uplaner -pnur-test planer -e 'SELECT 1' >/dev/null 2>&1; do
  i=$((i+1)); [ $i -lt 60 ] || { echo "MariaDB startet nicht"; exit 1; }; sleep 1
done
docker exec planer-test-web sh -c 'find /var/www/html -name "*.php" -exec php -l {} \; | grep -v "^No syntax" || true; php -v | head -1'
docker exec planer-test-db mariadb --version
python3 test.py
python3 test_trainer.py
