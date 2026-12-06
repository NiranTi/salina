#!/usr/bin/env bash
# Membuat proyek Laravel baru + memasang backend Klinik Salina, lalu migrate, seed, dan test.
# Prasyarat: PHP >= 8.2 (ext: sqlite3/pdo_sqlite, mbstring, xml, curl, zip), Composer 2.
# Pemakaian:  ./setup.sh [nama-folder]      (default: salina-clinic)
set -euo pipefail

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DIR="${1:-salina-clinic}"

[ -e "$DIR" ] && { echo "Folder '$DIR' sudah ada. Pilih nama lain."; exit 1; }

composer create-project laravel/laravel "$DIR" --prefer-dist --no-interaction
cd "$DIR"

# Sanctum (token API) + routes/api.php
php artisan install:api --no-interaction

# Pasang kode backend (menimpa routes/api.php dan DatabaseSeeder bawaan)
cp -R "$HERE/app/." ./app/
cp -R "$HERE/config/." ./config/
cp -R "$HERE/database/." ./database/
cp -R "$HERE/routes/." ./routes/
cp -R "$HERE/tests/." ./tests/

# Zona waktu & bahasa
for kv in "APP_TIMEZONE=Asia/Jakarta" "APP_LOCALE=id" "APP_FAKER_LOCALE=id_ID"; do
  k="${kv%%=*}"
  if grep -q "^$k=" .env; then sed -i.bak "s|^$k=.*|$kv|" .env; else echo "$kv" >> .env; fi
done
rm -f .env.bak

php artisan migrate:fresh --seed --force
php artisan test

cat <<MSG

Selesai. Jalankan server:
  cd $DIR && php artisan serve
Lalu ikuti contoh curl di README.md.
Akun demo: nadia / password (resepsionis), admin / password (admin).
MSG
