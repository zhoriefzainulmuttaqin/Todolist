# Todolist

Aplikasi Laravel untuk mengelola tugas dan kelompok instruksi. Antarmuka web memakai akun pengguna. Integrasi AI memakai MCP atau API melalui menu **Hubungkan AI**.

## Pengembangan lokal

Siapkan PHP 8.5, Composer 2, Node.js 24, dan MySQL. Perintah berikut memasang dependensi PHP dan menyiapkan `.env` untuk instalasi baru.

```powershell
composer install --no-interaction
if (-not (Test-Path -LiteralPath '.env')) {
    Copy-Item -LiteralPath '.env.example' -Destination '.env'
    php artisan key:generate --no-interaction
}
```

Atur koneksi MySQL lokal di `.env` sebelum menjalankan migrasi.

```powershell
php artisan migrate --no-interaction
npm ci
npm run build
composer run dev
```

Pada database pengembangan baru, `php artisan db:seed --class=SuperAdminSeeder --no-interaction` membuat akun `superadmin@todo.test` dengan kata sandi `password`. Seeder lokal juga memberi akun ini kepemilikan tugas lama yang masih kosong. Jalankan `php vendor/bin/phpunit --do-not-cache-result` dengan konfigurasi pengujian SQLite dalam memori dari `phpunit.xml`. Jika shell sudah menetapkan variabel `DB_*`, pastikan nilainya menunjuk ke database uji sebelum menjalankan tes.

## Penggunaan

- Masukkan arahan lewat formulir impor, API, atau MCP. Buka draf, tinjau pilihan tugas, lalu terbitkan dari web.
- Buat proyek pribadi melalui menu **Proyek**. Tugas baru dan hasil impor dari halaman proyek masuk ke proyek itu. Pindahkan tugas lama lewat formulir edit.
- Gunakan Board untuk memindahkan status tugas sendiri. PIC adalah penanda teks.
- Untuk MCP lokal lewat stdio, isi `MCP_TOKEN` dengan token akun yang dibuat di menu **Hubungkan AI**.
- Buka Arsip untuk memulihkan tugas ke status terakhir. Aksi penghapusan tugas dari web dan MCP mengarsipkan tugas. Riwayat memperlihatkan perubahan serta pelakunya.

## Rilis Hostinger

Workflow **Verify and package for Hostinger** membangun aset Vite dan menjalankan PHPUnit pada SQLite serta MariaDB 11.8 yang terisolasi. Push ke `master`, tag `v*`, dan **Run workflow** menghasilkan artefak `todolist-<commit>` setelah tes lulus. Unduh artefak dari tab **Actions**, buka lapisan ZIP, dan gunakan berkas `todolist-<commit>.tar.gz` di dalamnya. Paket memuat aplikasi, aset produksi, dan dependensi Composer runtime. Kredensial server dan backup database disimpan di Hostinger.

Untuk membangun paket secara manual, jalankan `npm ci`, `npm run build` dan `bash .github/scripts/package-hostinger.sh /path/to/todolist-<commit>.tar.gz` dari checkout commit yang sama.

### Siapkan staging dan server

1. Buat situs staging dengan database MariaDB dan kredensial tersendiri. Aktifkan SSH dan HTTPS, pilih PHP 8.5 di hPanel, lalu cek `php -v`, `php -m` untuk `pdo_mysql`, dan `composer2 --version` lewat SSH. Cek versi MariaDB di phpMyAdmin dengan `SELECT VERSION()`. Uji staging pada versi MariaDB yang sama dengan tujuan produksi bila berbeda dari CI. [PHP Hostinger](https://www.hostinger.com/support/1575755-how-to-change-the-php-version-of-your-hostinger-hosting-plan/), [SSH Hostinger](https://www.hostinger.com/support/1583645-how-to-enable-ssh-access-in-hostinger/), [Composer Hostinger](https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger/), [Versi database Hostinger](https://www.hostinger.com/support/how-to-check-your-database-version-in-phpmyadmin-at-hostinger/).
2. Gunakan `public_html` khusus situs Todolist dan folder privat `todolist` di sebelahnya. Salin nama domain dan path dari hPanel. Periksa isi web root lama sebelum mengganti file. Simpan halaman bawaan yang bentrok di folder backup privat bila web root baru masih memuatnya. [Web root Hostinger](https://www.hostinger.com/support/1583494-what-is-the-path-to-your-website-s-root-home-directory-and-how-to-change-it-in-hostinger/).

```bash
web_root="$(realpath -e -- /home/u12345678/domains/todo.example.com/public_html)"
private_root="$(dirname -- "$web_root")/todolist"
release_id='GANTI_DENGAN_HASH_COMMIT_DARI_ARTEFAK'
release="$private_root/releases/$release_id"
archive="$private_root/incoming/todolist-$release_id.tar.gz"

(umask 077; test -d "$web_root" && mkdir -p -- "$private_root"/{incoming,releases,shared,backups})
```

Unggah `.tar.gz` lewat SFTP ke `incoming`. Perintah di bawah mengekstrak paket ke direktori rilis baru dan menautkan konfigurasi serta penyimpanan bersama di luar web root.

```bash
(
    set -e
    umask 077
    [[ "$release_id" =~ ^([0-9a-f]{40}|[0-9a-f]{64})$ ]]
    test -d "$web_root"
    test -f "$archive"
    mkdir -- "$release"
    tar -xzf "$archive" -C "$release"
    test -s "$release/public/build/manifest.json"
    test -f "$release/vendor/autoload.php"
    composer2 --working-dir="$release" check-platform-reqs --no-dev

    if [[ ! -e "$private_root/shared/.env" ]]; then
        (set -o noclobber; cat "$release/.env.example" > "$private_root/shared/.env")
    fi
    chmod 600 "$private_root/shared/.env"

    if [[ ! -d "$private_root/shared/storage" ]]; then
        cp -a -- "$release/storage" "$private_root/shared/storage"
    fi
    mv -- "$release/storage" "$release/storage-template"
    ln -s -- "$private_root/shared/storage" "$release/storage"
    ln -s -- "$private_root/shared/.env" "$release/.env"
    chmod -R u+rwX "$private_root/shared/storage" "$release/bootstrap/cache"
)
```

Edit `todolist/shared/.env` di SSH. Gunakan host database, nama database, dan kredensial dari hPanel. Pakai URL HTTPS kanonis yang sama dengan domain yang dibuka pengguna. `SESSION_DOMAIN=null` membatasi cookie pada host tersebut. Simpan konfigurasi di file privat ini saat mengganti rilis. [Konfigurasi Laravel](https://laravel.com/docs/13.x/configuration), [MariaDB di Hostinger](https://www.hostinger.com/support/1583226-which-database-management-system-is-used-at-hostinger/).

```dotenv
APP_NAME=Todolist
APP_ENV=production
APP_DEBUG=false
APP_MAINTENANCE_DRIVER=file
APP_URL=https://todo.example.com
LOG_LEVEL=warning

DB_CONNECTION=mariadb
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=u12345678_todolist
DB_USERNAME=u12345678_todo
DB_PASSWORD='ganti-dengan-kata-sandi-hpanel'

SESSION_DRIVER=database
SESSION_DOMAIN=null
SESSION_PATH=/
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=database
```

Untuk instalasi baru dengan `APP_KEY` kosong, jalankan `php artisan key:generate --force --no-interaction` dari direktori rilis. Saat memindahkan instalasi lama, bawa `APP_KEY` lama melalui jalur privat dan pertahankan untuk rilis berikutnya.

### Siapkan database

- **Instalasi baru.** Buat database kosong khusus aplikasi di hPanel. Periksa nama database yang efektif dengan `php artisan db:show --no-interaction` dari direktori rilis, lalu jalankan `php artisan migrate --force --no-interaction`.
- **Impor data Todolist lama.** Ekspor struktur dan isi database sumber, termasuk tabel `migrations`, akun, role, tugas, dan directive. Impor dulu ke database staging yang baru dan bandingkan riwayat migrasi serta jumlah baris utama dengan sumber. Periksa kompatibilitas kolasi dan sintaks dump bila sumbernya MySQL. Saat cutover, hentikan penulisan di sumber, ekspor ulang data final, lalu impor ke database tujuan yang baru. Jalankan `php artisan db:show --no-interaction` dan `php artisan migrate:status --no-interaction` untuk mengonfirmasi target dan riwayatnya sebelum `php artisan migrate --force --no-interaction`. Bila ledger hilang atau skema menyimpang, selesaikan rekonsiliasi di staging sebelum melanjutkan. [Impor database Hostinger](https://www.hostinger.com/support/1884149-how-to-import-a-database-with-phpmyadmin-in-hostinger/).
- **Pembaruan produksi.** Setelah persiapan staging lulus, jalankan `php artisan down --no-interaction` dari rilis aktif dan jeda semua penulis lain ke database. Ambil backup database, konfigurasi privat, dan data penyimpanan sebelum migrasi. Verifikasi backup database lewat pemulihan ke database terpisah. Dari rilis baru, periksa `db:show` dan `migrate:status`, lalu jalankan `php artisan migrate --force --no-interaction` untuk migrasi yang tertunda. Simpan direktori rilis aktif sebagai titik pemulihan. [Ekspor database Hostinger](https://www.hostinger.com/support/4536328-how-to-export-a-database-over-ssh-in-hostinger/).

Simpan dump dan backup di folder privat dengan hak akses terbatas. Untuk database berisi data, pertahankan ledger asli dan gunakan migrasi tambahan. Operasi `migrate:fresh`, `migrate:refresh`, dan `db:wipe` bersifat destruktif.

### Buat superadmin pertama

Jalankan langkah ini setelah migrasi pada database tujuan yang belum punya superadmin. Gunakan akun superadmin yang ikut terimpor untuk mempertahankan akun dan perannya. Jika akun impor masih memakai kata sandi bawaan pengembangan, ubah melalui menu **Pengguna** sebelum domain dibuka ke publik. Selesaikan pemulihan akses admin lebih dulu jika seluruh superadmin yang terimpor nonaktif. Pastikan `php artisan env --no-interaction` menampilkan `production`. Masukkan alamat email dan kata sandi acak sepanjang 16 sampai 72 byte melalui prompt Bash. Nama opsional di `SUPERADMIN_NAME` menggunakan `Super Admin` bila kosong.

```bash
(
    set -e
    cd -- "$release"
    php artisan config:clear --no-interaction
    read -r -p 'Email superadmin: ' SUPERADMIN_EMAIL
    read -r -s -p 'Kata sandi superadmin: ' SUPERADMIN_PASSWORD
    printf '\n'
    SUPERADMIN_EMAIL="$SUPERADMIN_EMAIL" SUPERADMIN_PASSWORD="$SUPERADMIN_PASSWORD" \
        php artisan db:seed --class=SuperAdminSeeder --force --no-interaction
)
```

Seeder berhenti bila email sudah dimiliki akun lain. Jika sudah ada superadmin, perintah selesai tanpa mengubah akun atau membuat akun baru. Status aktif, kata sandi, role pengguna, dan kepemilikan tugas yang sudah tersimpan tetap dipertahankan. Kredensial bootstrap dari prompt hanya tersedia di proses CLI rilis tersebut.

### Aktifkan rilis

Pada pemasangan pertama, siapkan `public_html/index.php` dengan isi di bawah. Gunakan jembatan yang sama pada pembaruan berikutnya. Laravel membaca `public/build/manifest.json` dari rilis privat, sedangkan web server mengirim aset statis dari `public_html/build`.

```php
<?php

require dirname(__DIR__).'/todolist/current/public/index.php';
```

Jika hPanel menyimpan aturan khusus situs di `.htaccess`, gabungkan aturan itu ke `public/.htaccess` pada direktori rilis sebelum aktivasi. Setelah database siap, periksa kembali `index.php` tersebut dan jalankan perintah melalui SSH. Untuk pembaruan, catat nilai `readlink -f -- "$private_root/current"` sebelum memindahkannya.

```bash
(
    set -e
    cd -- "$release"
    php -l "$web_root/index.php"
    test ! -L "$web_root/build"
    if [[ -e "$private_root/current" ]]; then
        test -L "$private_root/current"
    fi

    php artisan optimize --no-interaction
    cp -a -- public/build "$web_root/"
    cp -- public/.htaccess public/favicon.ico public/robots.txt "$web_root/"
    chmod -R a+rX "$web_root/build"
    chmod 644 "$web_root/"{.htaccess,index.php,favicon.ico,robots.txt}
    ln -s -- "$release" "$private_root/current-next"
    mv -Tf -- "$private_root/current-next" "$private_root/current"
    php artisan up --no-interaction
)
```

Pertahankan aplikasi, `.env`, `vendor`, `storage`, dan backup di sisi privat. Aset dengan nama ber-hash dari versi sebelumnya boleh tetap tersedia untuk browser yang masih memuat halaman lama. [Panduan deployment Laravel](https://laravel.com/docs/13.x/deployment).

### Periksa dan pulihkan

1. Cek `/up` dan `/login` lewat HTTPS, lalu pastikan file JS dan CSS dari `/build/` berhasil dimuat. Buka `/.env`, `/vendor/autoload.php`, dan `/storage/logs/laravel.log` dari browser. Ketiganya harus ditolak atau tidak ditemukan.
2. Masuk dan keluar dengan akun admin. Buka daftar tugas, uji buat dan selesaikan satu tugas uji di staging, dan cek ruang akses akun biasa. Buka menu **Hubungkan AI** dan pastikan URL yang ditampilkan memakai domain HTTPS kanonis. Jika konektor dipakai, uji panggilan berskala kecil dari akun staging. Pada database impor, cocokkan sampel data dan kepemilikan dengan hasil ekspor.
3. Pastikan akun integrasi memiliki izin **Lihat tugas** dan **Buat tugas** untuk membuka URL tinjauan draf. Peran bawaan yang memakai konektor sudah mencakup keduanya.
4. Jika rilis gagal, masuk ke mode maintenance. Apabila skema hasil migrasi kompatibel dengan kode lama, atur `release` ke direktori rilis sebelumnya, periksa asetnya, lalu ulangi perintah aktivasi. Jika skema perlu dipulihkan, cadangkan kondisi terkini dan pulihkan backup sebelum rilis ke database baru. Selaraskan data yang ditulis sejak backup, arahkan `.env` ke database hasil pemulihan, jalankan `php artisan config:clear --no-interaction`, lalu aktifkan rilis sebelumnya dan ulangi pemeriksaan.

Rilis sebelum fitur arsip dan draf memiliki perilaku penghapusan dan penerbitan yang berbeda. Setelah pengguna menulis data dengan fitur baru, perlakukan versi lama itu sebagai rilis yang tidak kompatibel. Gunakan rilis perbaikan dengan format data yang sama, atau pulihkan snapshot sebelum perubahan ke database baru dan rekonsiliasi penulisan setelah snapshot sebelum mengaktifkan versi sebelumnya.
