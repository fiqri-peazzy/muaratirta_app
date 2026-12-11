# 🌊 PERUMDA Air Minum Muara Tirta

Website layanan digital **PERUMDA Air Minum Muara Tirta Kota Gorontalo** untuk pelanggan dan administrator.

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![Composer](https://img.shields.io/badge/Dependencies-Composer-885630?logo=composer&logoColor=white)
![Database](https://img.shields.io/badge/Database-MySQL%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)

## ✨ Fitur utama

- Informasi layanan, berita, promo, gangguan, dan infrastruktur.
- Pengecekan tagihan air pelanggan.
- Formulir pengaduan dan permohonan sambungan baru.
- Area admin untuk mengelola konten dan layanan.
- Asisten virtual dengan integrasi Gemini (memerlukan API key).
- Pengiriman email dan penyimpanan file ke Cloudflare R2 (memerlukan konfigurasi).

## 🧰 Teknologi

- PHP 8.3 (versi yang digunakan untuk pengembangan lokal)
- MySQL atau MariaDB melalui ekstensi `mysqli`
- Composer: PHPMailer, PHP dotenv, AWS SDK, dan Dompdf
- PHP built-in web server dengan `router.php` untuk URL lokal

## 📁 Struktur proyek

| Path | Keterangan |
| --- | --- |
| `index.php`, `berita.php`, `cek-tagihan.php`, dan halaman root lainnya | Halaman publik |
| `admin/` | Halaman dan modul administrator |
| `api/` | Endpoint API aplikasi |
| `app/controllers/` | Logika aplikasi |
| `app/db/` | Koneksi dan helper database |
| `app/helpers/` | Integrasi API, email, penyimpanan, dan helper lainnya |
| `assets/` | CSS, JavaScript, gambar, dan aset publik |
| `router.php` | Router untuk PHP built-in server lokal |
| `.htaccess` | Rewrite URL pada Apache/LiteSpeed |

## 🚀 Menjalankan secara lokal

### 1. Siapkan kebutuhan

Pastikan tersedia:

- PHP 8.3 dan ekstensi `mysqli` (ekstensi `curl` disarankan).
- Composer.
- MySQL/MariaDB yang berjalan.

### 2. Ambil kode dan pasang dependensi

```powershell
git clone https://github.com/fiqri-peazzy/muaratirta_app.git
Set-Location muaratirta_app
composer install
```

### 3. Buat konfigurasi `.env`

Buat file bernama `.env` di direktori utama proyek. File ini **tidak dilacak Git** dan tidak boleh berisi kredensial yang dibagikan atau di-commit.

Contoh konfigurasi dasar:

```dotenv
APP_ENV=local
APP_URL=http://localhost:8000

DB_HOST=127.0.0.1
DB_USER=root
DB_PASS=
DB_NAME=muaratirta

# Diperlukan untuk fitur cek tagihan.
TAGIHAN_API_URL=http://gorontalo.homeip.net/webapi/pelanggan/getTagihan
TAGIHAN_DETAIL_API_URL=http://gorontalo.homeip.net/webapi/pelanggan/getTagihanDetail
TAGIHAN_API_TOKEN=isi_token_tagihan

# Opsional: diperlukan hanya jika fitur integrasi terkait digunakan.
GEMINI_API_KEY=
EMAIL_HOST=smtp.gmail.com
EMAIL_USERNAME=
EMAIL_PASSWORD=
EMAIL_FROM_NAME=Muara Tirta
```

Untuk cek tagihan, `TAGIHAN_API_URL` menunjuk endpoint ringkasan (`getTagihan`) dan `TAGIHAN_DETAIL_API_URL` menunjuk endpoint rincian per periode (`getTagihanDetail`). Aplikasi mengambil daftar periode dari endpoint detail, lalu menambahkan `RET` dari endpoint ringkasan hanya ke periode yang sama dan jika total ringkasan cocok dengan jumlah tagihan per periode. Nilai total tidak ditambahkan dua kali. `RETRIBUSI_API_URL` dan `RETRIBUSI_API_TOKEN` hanya diperlukan untuk integrasi retribusi terpisah lainnya.

Untuk memakai fitur upload Cloudflare R2, isi konfigurasi berikut dengan kredensial milik environment lokal:

```dotenv
R2_ENDPOINT=https://<account-id>.r2.cloudflarestorage.com
R2_ACCESS_KEY=<access-key>
R2_SECRET_KEY=<secret-key>
R2_BUCKET=<bucket-name>
R2_PUBLIC_URL=<public-base-url>
```

### 4. Siapkan database

Pastikan database yang disebut pada `DB_NAME` sudah tersedia dan kredensial `DB_*` sesuai. **Dump skema/data SQL tidak disertakan di repository**, jadi minta skema database yang sesuai kepada pengelola proyek sebelum mencoba halaman yang memerlukan database.

### 5. Jalankan dengan `router.php`

Dari direktori utama proyek:

```powershell
php -S 127.0.0.1:8000 router.php
```

Buka **http://127.0.0.1:8000** di browser. Gunakan `router.php` sebagai argumen server agar URL seperti `/login`, `/admin/`, dan URL berita dengan slug diarahkan seperti konfigurasi rewrite di `.htaccess`.

Server bawaan PHP ini hanya untuk pengembangan lokal—jangan gunakan sebagai server produksi.

## 🔌 Endpoint aplikasi

| Endpoint | Kegunaan |
| --- | --- |
| `POST /api/get-tagihan-detail.php` | Mengambil rincian tagihan pelanggan (`id_pel`) |
| `POST /api/chat-handler.php` | Menangani pesan asisten virtual |

## 🛠️ Troubleshooting

- **Database connection error** — pastikan MySQL/MariaDB berjalan, ekstensi `mysqli` aktif, dan konfigurasi `DB_*` benar.
- **Dependensi tidak ditemukan** — jalankan `composer install` dari direktori utama.
- **URL lokal tidak ditemukan atau aset admin gagal dimuat** — pastikan server dijalankan dengan `php -S 127.0.0.1:8000 router.php`, bukan tanpa router.
- **Integrasi eksternal tidak merespons** — periksa token/API key dan koneksi jaringan. Kredensial integrasi tidak disediakan di repository.

## 🔐 Catatan keamanan

- Simpan kredensial lokal hanya di `.env`; jangan commit atau membagikannya.
- Gunakan database dan akun layanan khusus untuk pengembangan.
- PHP built-in server dan data lokal tidak ditujukan untuk produksi.
