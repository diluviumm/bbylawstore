# Deploy Bbylaa Store ke server dilu

Panduan ini menjalankan versi PHP + SQLite di `bbylawstore.naygars.site`.
Beda mendasar dari versi lama: **pesanan benar-benar tersimpan di server**,
bukan dikirim ke Google Apps Script yang sudah mati.

---

## 0. Prasyarat (sudah tersedia di dilu)

| Kebutuhan | Status di dilu |
|---|---|
| PHP 8.3 + `pdo_sqlite`, `sqlite3`, `mbstring`, `json` | ✓ |
| Caddy dengan `php_fastcgi` | ✓ (dipakai loker/padelio) |
| PHP-FPM pool `www-data` (`/run/php/php8.3-fpm.sock`) | ✓ |
| Node/npm (hanya untuk build CSS) | jalankan build di laptop |

---

## 1. Build aset di laptop (sekali per perubahan tampilan)

```bash
cd ~/me/github/bbylawstore
npm ci --omit=dev 2>/dev/null || npm install
npx tailwindcss -i ./tailwind/input.css -o ./public/assets/css/app.css --minify
```

`public/assets/css/app.css` ikut di-commit supaya server tidak perlu Node.

---

## 2. Kirim ke server

```bash
rsync -az --delete \
  --exclude '.git' --exclude 'node_modules' --exclude 'data/*.sqlite*' \
  --exclude '.env' --exclude '.env.local' --exclude 'legacy' \
  ~/me/github/bbylawstore/ dilu:/srv/bbylawstore/
```

> `legacy/` berisi situs statis lama (arsip). Tidak perlu ikut ke server.

---

## 3. Siapkan direktori data & izin

```bash
ssh dilu
sudo mkdir -p /srv/bbylawstore/data
sudo chown -R www-data:www-data /srv/bbylawstore/data
sudo chmod 750 /srv/bbylawstore/data
```

`data/` menyimpan `bbylaa.sqlite`. **Jangan** taruh di dalam `public/`.

---

## 4. Inisialisasi database + admin

```bash
ssh dilu
cd /srv/bbylawstore
sudo -u www-data BBY_ADMIN_PASS='GANTI-INI-JANGAN-PAKAI-BAWaan' php bin/install.php
```

Keluaran yang benar:

```
Admin dibuat → username: admin
Skema siap. {"produk":45,"varian":123,"kategori":8,"pesanan":0}
```

Install ulang aman: skema `IF NOT EXISTS`, katalog di-UPSERT, **pesanan tidak
pernah disentuh**, dan password admin tidak ditimpa.

---

## 5. Caddy

File `deploy/bbylawstore.caddy` (di repo ini) menggantikan blok `file_server`
lama. Inti perubahan:

```
root * /srv/bbylawstore/public
php_fastcgi unix//run/php/php8.3-fpm.sock
```

Pasang:

```bash
sudo cp deploy/bbylawstore.caddy /etc/caddy/naygars-sites/bbylawstore.caddy
sudo caddy validate --config /etc/caddy/Caddyfile
sudo systemctl reload caddy
```

---

## 6. Verifikasi setelah deploy

```bash
curl -s -o /dev/null -w 'home=%{http_code}\n'   https://bbylawstore.naygars.site/
curl -s -o /dev/null -w 'admin=%{http_code}\n'  https://bbylawstore.naygars.site/admin/login
curl -s -o /dev/null -w 'css=%{http_code}\n'    https://bbylawstore.naygars.site/assets/css/app.css
curl -s -o /dev/null -w 'robots=%{http_code}\n' https://bbylawstore.naygars.site/robots.txt
```

Uji checkout nyata:

```bash
# tambah item + checkout lewat browser, lalu:
ssh dilu "sudo -u www-data sqlite3 /srv/bbylawstore/data/bbylaa.sqlite \
  'select code,customer_name,total,status,created_at from orders order by id desc limit 5;'"
```

Baris baru harus muncul **sebelum** pembeli menekan tombol WhatsApp.

---

## 7. Backup harian

`deploy/backup.sh` membuat salinan konsisten (`.backup` SQLite, bukan `cp`) dan
menyimpannya 14 hari:

```bash
sudo cp deploy/backup.sh /usr/local/bin/bbylawstore-backup
sudo chmod +x /usr/local/bin/bbylawstore-backup
sudo crontab -e   # tambahkan:
# 20 3 * * *  /usr/local/bin/bbylawstore-backup >/var/log/bbylawstore-backup.log 2>&1
```

Uji restore:

```bash
sudo systemctl stop php8.3-fpm
sudo cp /var/backups/bbylawstore/bbylaa-YYYYmmdd-HHMM.sqlite /srv/bbylawstore/data/bbylaa.sqlite
sudo chown www-data:www-data /srv/bbylawstore/data/bbylaa.sqlite
sudo systemctl start php8.3-fpm
```

---

## 8. Ganti password admin

Lewat web: `/admin/akun` (butuh password lama).
Lewat server bila password hilang:

```bash
sudo -u www-data php /srv/bbylawstore/bin/passwd.php --gen
```

---

## 9. Kalau ada masalah

| Gejala | Cek |
|---|---|
| 502 Bad Gateway | `sudo systemctl status php8.3-fpm` dan `sudo tail -50 /var/log/php8.3-fpm.log` |
| 500 di semua halaman | `sudo -u www-data php -r 'require "/srv/bbylawstore/app/bootstrap.php"; echo "ok\n";'` |
| Halaman tampil tanpa gaya | `app.css` 404 → cek `root` Caddy menunjuk ke `/public`, dan file hasil build ikut ter-rsync |
| Pesanan tidak muncul di admin | pastikan bukan kategori tutup; cek `select count(*) from orders;` |
| "Sesi kedaluwarsa" saat checkout | sesi PHP tidak bisa menulis → cek izin `session.save_path` |

---

## 10. Staging (`bbylawstore-staging.naygars.site`)

Staging = salinan produksi untuk menguji perubahan tanpa menyentuh toko asli.
Dibuat 12 Des 2026 di dilu (`/srv/bbylawstore-staging`, PHP-FPM 8.5, Caddy
`/etc/caddy/naygars-sites/bbylawstore-staging.caddy`, wildcard `*.naygars.site`
sudah menutup DNS/tunnel).

```bash
# 1. kode (WAJIB sertakan exclude runtime: backgrounds, banners, .env)
rsync -a --delete --exclude '.git' --exclude 'node_modules' --exclude 'data' --exclude '.env' --exclude '.env.local' \
  --exclude 'public/assets/img/backgrounds/*' --exclude 'public/assets/img/banners/banner-*' \
  -e ssh --rsync-path="sudo rsync" ./ dilu:/srv/bbylawstore-staging/
# 1b. pastikan folder unggahan runtime bisa ditulis PHP-FPM (www-data), sekali per setup
ssh dilu 'sudo chown www-data:www-data /srv/bbylawstore-staging/public/assets/img/backgrounds /srv/bbylawstore-staging/public/assets/img/banners'
# 2. DB (salinan konsisten dari produksi) + izin
ssh dilu 'sudo mkdir -p /srv/bbylawstore-staging/data && \
  sudo sqlite3 /srv/bbylawstore/data/bbylaa.sqlite ".backup /srv/bbylawstore-staging/data/bbylaa.sqlite" && \
  sudo chown -R www-data:www-data /srv/bbylawstore-staging/data'
# 3. migrasi skema (AMAN: tidak menyeed ulang katalog, tidak menghapus apa pun)
ssh dilu 'cd /srv/bbylawstore-staging && sudo -u www-data php bin/migrate.php'
# 4. (opsional) seed subkategori awal dari katalog lama
ssh dilu 'cd /srv/bbylawstore-staging && sudo -u www-data php bin/seed-subcategories.php'
```

Catatan penting:

- `bin/install.php` **jangan** dijalankan pada salinan produksi: ia menyeed
  ulang katalog dari `products.json` dan bisa menimpa suntingan admin. Untuk DB
  yang sudah berisi data, gunakan `bin/migrate.php`.
- Background yang di-upload lewat panel admin disimpan di
  `public/assets/img/backgrounds/` (runtime, tidak ada di repo). Saat membuat
  staging baru, salin juga folder itu dari produksi:
  `sudo cp -a /srv/bbylawstore/public/assets/img/backgrounds/. /srv/bbylawstore-staging/public/assets/img/backgrounds/`
- Blok Caddy staging menambahkan `X-Robots-Tag: noindex` agar tidak bersaing dengan produksi di mesin pencari.
- `.env` staging berisi `BBY_ALLOWED_HOSTS=bbylawstore-staging.naygars.site` (canonical/OG tidak menunjuk ke produksi).
- Password admin staging terpisah dari produksi (`bin/passwd.php --gen` dengan `BBY_DB` staging).
- **Wajib setelah rsync ke dilu: `sudo systemctl reload php8.5-fpm`** - opcache FPM disetel `validate_timestamps = 0` (`/etc/php/8.5/fpm/conf.d/99-loker-tuning.ini`), jadi kode baru tidak akan dimuat tanpa reload.
- **Naikkan `BBY_VERSION` di setiap deploy yang mengubah aset** - Cloudflare menyajikan `admin.js`/`app.css` lama untuk URL `?v=` yang sama (immutable cache).
- Jangan jalankan `rsync --delete` tanpa `--exclude 'public/assets/img/backgrounds/bg-*'`, `--exclude 'public/assets/img/banners/banner-*'` dan `--exclude '.env'` di staging - file runtime (background + banner hasil upload) dan .env staging akan terhapus.
- Folder unggahan runtime (backgrounds, banners) harus dimiliki `www-data:www-data` di server — bila tidak, unggah admin gagal dengan "Gagal menyimpan gambar".
- Banner beranda dapat diganti admin di `/admin/banner` (setting `home_banner`, file di `public/assets/img/banners/`); kosong = banner bawaan `banner-1200.jpg`.
