# Portal Recruitment Space & Shapes

Portal rekrutmen berbasis Laravel 12 dengan dua area:

- **Portal pelamar** (`/`): pendaftaran dan login kandidat, pencarian lowongan, detail dan kriteria posisi, pengiriman CV, status serta riwayat seleksi, dan notifikasi email hasil seleksi.
- **Dashboard HRD** (`/hrd`): ringkasan rekrutmen, CRUD lowongan, daftar kandidat dan CV, screening Gemini satu per satu atau batch, verifikasi bukti per kriteria, keputusan screening, dan riwayat proses.

Pelamar dan HRD memakai halaman login terpisah: pelamar masuk di `/login`, HRD masuk di `/hrd/login`. Setiap halaman hanya menerima akun dengan peran yang sesuai.

Jika `HRD_URL` diisi di `.env`, dashboard HRD hanya dapat dibuka dari alamat tersebut dan portal pelamar hanya dari `APP_URL`. HRD memakai host `localhost`, bukan `127.0.0.1`, agar cookie sesi kedua portal tidak saling menimpa. Jalankan dua server:

```bash
php artisan serve --host=127.0.0.1 --port=8000   # portal pelamar (APP_URL)
php artisan serve --host=localhost --port=8001   # dashboard HRD (HRD_URL)
```

Registrasi publik hanya membuat akun **pelamar**. Akun HRD hanya dapat dibuat melalui perintah Artisan:

```bash
php artisan hrd:create-user
```

Nama, email, atau kata sandi akun HRD yang sudah ada dapat diubah dengan:

```bash
php artisan hrd:update-user
```

## Menjalankan aplikasi

Persyaratan: PHP 8.2+, Composer, Node.js/npm, dan ekstensi PHP `sqlite`, `zip`, `dom`, serta `fileinfo`.

```bash
composer install
npm install
php artisan migrate --seed
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Database contoh menggunakan SQLite (`database/database.sqlite`). Seeder hanya menyiapkan beberapa lowongan contoh; buat akun HRD secara terpisah memakai perintah di atas.

## Analisis CV dengan Gemini

Screening AI menggunakan Google Gemini. Setiap CV yang masuk dianalisis otomatis sesaat setelah lamaran dikirim (tanpa queue worker; berjalan setelah respons halaman terkirim). Sebelum mengaktifkan fitur tersebut:

1. Dapatkan API key Gemini melalui jalur internal perusahaan.
2. Simpan API key di `.env` lokal, **jangan kirim key melalui chat atau commit ke git**:

   ```dotenv
   GEMINI_API_KEY=isi_api_key_di_lingkungan_lokal
   GEMINI_MODEL=gemini-3.1-flash-lite
   ```

3. Jalankan `php artisan config:clear` setelah mengubah konfigurasi.
4. Konfigurasikan kebijakan privasi perusahaan sebelum CV dikirim ke Google Gemini. Kandidat diberi tahu di formulir lamaran bahwa CV mereka dianalisis otomatis melalui Gemini.

Gemini mendukung CV PDF dan DOCX. Jika analisis otomatis gagal, kegagalannya dicatat di riwayat kandidat. HRD dapat menjalankan ulang analisis satu per satu, batch hingga lima CV, atau tombol **Analisis semua yang belum** (maksimal 20 CV per klik). Hasilnya menampilkan skor, bukti, kekuatan, dan gap, tetapi **bukan keputusan otomatis**. HRD wajib memverifikasi isi CV dan membuat keputusan seleksi sendiri. Tanpa API key atau jika layanan gagal, aplikasi menampilkan error yang jelas dan tidak membuat skor palsu.

## Email hasil seleksi

Notifikasi status memerlukan konfigurasi SMTP pada `.env`, termasuk `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_FROM_ADDRESS`. Konfigurasi `MAIL_MAILER=log` bawaan tidak mengirim email; aplikasi akan menyatakan hal tersebut agar HRD tidak mengira kandidat sudah menerima pesan.

## Penyimpanan CV

CV disimpan pada disk privat lokal Laravel (`storage/app/private/resumes`). Unduhan dilayani melalui endpoint terautentikasi dan dibatasi ke kandidat pemilik lamaran atau HRD yang sudah login.

## Pengujian

```bash
php artisan test
npm run build
vendor/bin/pint --test
```
