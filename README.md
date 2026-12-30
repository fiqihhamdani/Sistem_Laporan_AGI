# Sistem Pelaporan dan Monitoring Akar Global Inisiatif

Aplikasi internal berbasis Laravel 12, Blade, Vite, dan MySQL 8.4. Antarmuka memakai Tailwind CSS, Vue 3 dengan TypeScript untuk kalender, dan Apache ECharts untuk diagram interaktif. Satu donor dapat mendanai beberapa proyek dan tiap proyek dapat memuat beberapa kegiatan. Setiap kegiatan memiliki daftar dokumen dan alur persetujuan tersendiri untuk tahap Sebelum Kegiatan dan Sesudah Kegiatan.

## Menjalankan dengan Docker Compose

Siapkan Docker Compose v2, Node.js 22.12+ dan npm. Jalankan dari direktori proyek.

```bash
bash scripts/setup-cloud.sh
docker compose up -d --wait app
```

Buka `http://localhost:3000/masuk` di mesin yang menjalankan Docker. Ubah `AGI_PORT` di `.env` jika port 3000 sudah dipakai.

Skrip membuat `.env` dan kata sandi MySQL lokal jika `.env` belum ada, memasang dependensi dari lockfile, menjalankan Vite, membangun PHP 8.4 dengan `pdo_mysql`, membuat kunci aplikasi, dan menjalankan migrasi. MySQL menggunakan volume Docker `mysql-data`. Berkas dokumen disimpan di `storage/app/private` dan diunduh melalui rute yang memeriksa akses pengguna. Pertahankan volume MySQL, folder privat, dan `APP_KEY` saat mencadangkan instalasi.

Jika menyiapkan `.env` sendiri dari `.env.example`, isi `DB_PASSWORD` sebelum menjalankan Compose. Pengaturan `DB_HOST=mysql` mengarah ke layanan MySQL di jaringan Docker. Ubah kredensial sebelum inisialisasi pertama. Perubahan variabel inisialisasi MySQL tidak mengganti akun yang sudah ada di volume.

### Data dan akun contoh

Untuk instalasi lokal yang baru, isi `AGI_DEMO_PASSWORD` di `.env` dengan kata sandi khusus demo (minimal 12 karakter), lalu jalankan:

```bash
docker compose run --rm app php artisan migrate --seed
```

Seeder membuat Donor Contoh AGI dan proyek Penguatan Organisasi Masyarakat Sipil dan Pengelolaan Sumber Daya Alam dengan total lima kegiatan, enam akun, serta contoh dokumen dan riwayat. Menjalankan seeder kembali menjaga akun, data, dan kata sandi yang sudah ada. Semua akun contoh menggunakan kata sandi yang diisi saat seeding pertama.

| Email | Peran |
| --- | --- |
| `director@akar.test` | Direktur Utama |
| `program@akar.test` | Manager Program |
| `mel@akar.test` | Tim MEL |
| `finance@akar.test` | Tim Keuangan |
| `lead@akar.test` | Kepala Program Kerja |
| `field@akar.test` | Staf Lapangan |

Kepala Program Kerja contoh ditunjuk untuk proyek Penguatan Organisasi Masyarakat Sipil. Staf Lapangan contoh ditugaskan pada tiga kegiatan dalam proyek tersebut. Untuk mencoba alur revisi, buka **Pelatihan Manajemen Organisasi** sebagai Staf Lapangan. Ajukan ulang **Rencana Anggaran Biaya** memakai `database/seeders/dokumen-contoh.pdf`. Periksa RAB sebagai Tim Keuangan dan **Kerangka Acuan Kegiatan** sebagai Manager Program. Berikan persetujuan tahap sebagai Manager Program atau Tim MEL.

Untuk instalasi tanpa data contoh, buat akun Tim MEL pertama melalui perintah interaktif ini. Tim MEL dapat membuat akun lain dari menu **Pengguna**.

```bash
docker compose exec app php artisan agi:create-mel mel@organisasi.example "Tim MEL"
```

### Menjalankan tanpa Docker

Siapkan PHP 8.4 dengan `pdo_mysql` dan ekstensi yang diperiksa Composer, Composer 2, Node.js 22.12+, dan MySQL 8.4. Buat database dan akun MySQL untuk aplikasi. Salin `.env.example` ke `.env`, lalu isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai server MySQL.

```bash
composer install
npm ci
npm run build
php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1 --port=3000
```

Untuk memuat contoh, isi `AGI_DEMO_PASSWORD` dan jalankan `php artisan db:seed`. PHP CLI dalam Docker mendukung 25 MB per berkas dan 80 MB per permintaan. Jika memakai PHP lokal dengan batas unggahan aplikasi hingga 25 MB, gunakan `upload_max_filesize=25M` dan `post_max_size=80M` agar tiga foto dapat dikirim sekaligus.

Instalasi ini menggunakan server pengembangan Laravel. Untuk deployment, arahkan document root ke `public/`, gunakan HTTPS, aktifkan `SESSION_SECURE_COOKIE=true`, dan simpan dokumen di luar document root. Gunakan akun sungguhan dan konfigurasi terpisah dari demo.

## Alur kerja

- Pada formulir **Proyek baru**, **Matriks proyek** langsung tampil. Isi minimal satu lokasi dengan Kabupaten/Kota, satu Koord, serta minimal satu PIC untuk setiap peran PO, FINC, dan MEL. Donor tambahan bersifat opsional dan periodenya diisi jika donor tersebut ditambahkan. Untuk memperbaruinya, buka **Atur matriks proyek** atau **Tentukan Koord** di detail proyek. Penunjukan PIC mencatat tanggung jawab dan catatan tugas. Hak akses kegiatan mengikuti aturan penugasan yang berlaku.
- Manager Program dan Tim MEL menambahkan nama donor melalui menu Donor, lalu membuat proyek dengan memilih donor utama. Manager Program dapat mengubah dan menghapus donor. Donor yang terkait dengan pendanaan proyek hanya dapat dihapus setelah hubungan pendanaannya dilepas. Nama proyek wajib diisi dan deskripsi opsional. Dari detail proyek, buat kegiatan dengan kode yang unik dalam proyeknya. Migrasi kode memberi kegiatan lama kode awal berbentuk `KEG-{id}` yang dapat diubah.
- Tanggal mulai dan selesai proyek juga menjadi periode pendanaan donor utama. Durasi ditampilkan dalam hari kalender, termasuk kedua tanggal. Migrasi menyalin tanggal pendanaan donor utama jika tanggal proyek lama masih kosong. Periode proyek dapat diperbarui dari **Ubah proyek**.
- Kegiatan baru dibuat tanpa tanggal pelaksanaan. Koord yang ditugaskan pada proyek memilih Staf Lapangan untuk tiap kegiatan dan menetapkan tanggal mulai serta selesai. Staf yang dipilih dapat mengusulkan tanggal. Kalender menampilkan jadwal resmi setelah Koord menetapkannya.
- Pada instalasi lama, jalankan `php artisan migrate` setelah memperbarui kode. Proyek lama tetap tersedia dengan donor berstatus Belum ditetapkan. Manager Program dapat memilih donor lewat Ubah proyek. Jika Koord lama di matriks berbeda dari Kepala Program yang sudah ditunjuk, penugasan Kepala Program dipakai. Koord lama dari matriks dipindahkan jika akunnya memenuhi syarat dan proyek belum memiliki Koord aktif. Tautan lama dengan awalan `/program` tetap bisa dibuka.
- Migrasi penjadwalan menyimpan tanggal jadwal lama sebagai tanggal mulai dan membiarkan tanggal selesai kosong jika belum diketahui. Tanggal rencana dicatat terpisah dari waktu mulai dan selesai aktual.
- Sebelum kegiatan, tim mengajukan Itinerary, ToR, dan Undangan. Setelah ketiganya disetujui, tim dapat mengajukan PJUM untuk diverifikasi Tim Keuangan. Sesudah kegiatan, tim mengisi Laporan Hasil beserta Rencana Tindak Lanjut, mengunggah Absensi dan Dokumentasi, mengisi atau mengunggah Catatan Lapangan/Notulensi, serta mengisi Realisasi Biaya dan melampirkan bukti untuk Tim Keuangan.
- Formulir dapat disimpan sebagai draf per akun. Setelah diajukan, isi formulir dan berkas privatnya masuk ke riwayat versi. Target dan pos anggaran dirujuk dari berkas ToR yang diunggah. Tim memasukkan nilai yang diperlukan saat mengisi laporan hasil dan realisasi.
- Manager Program dapat menghapus proyek dan kegiatan dari halaman detail. Setelah konfirmasi, penghapusan mencakup dokumen, lampiran, dan riwayat terkait. Penghapusan proyek juga menghapus kegiatan dan penugasannya. Akun pengguna tetap tersedia.
- Dokumentasi menerima 1–3 foto JPG per pengajuan. Untuk revisi, unggah kembali seluruh foto untuk versi baru. Setiap tindak lanjut dalam Laporan Hasil berisi tindakan, penanggung jawab, tenggat, dan urgensi. Dasbor memakai urgensi tertinggi dari versi terbaru.
- Tim MEL dan Manager Program menggunakan **Tentukan Koord** untuk menunjuk satu Koord (Kepala Program) per proyek. Akun Kepala Program Kerja atau Manager Program yang aktif dapat dipilih. Koord mengatur jadwal, menugaskan Staf Lapangan, dan mengajukan dokumen pada proyek tersebut. Pemeriksaan dokumen program yang diajukan sendiri dilakukan oleh Manager Program lain atau Tim MEL.
- Migrasi mempertahankan akses staf pada kegiatan yang sudah ada saat pembaruan. Penugasan eksplisit dan usulan sebelumnya tetap tersimpan. Menyimpan tim pada kegiatan lama menerapkan pilihan Koord pada akses kegiatan itu.
- Formulir kegiatan menyimpan Desa/Kelurahan, Kabupaten/Kota, dan detail lokasi secara terpisah. Kegiatan lama tetap menampilkan teks lokasi yang sudah tersimpan.
- Itinerary memakai donor dari proyek jika sudah ditetapkan dan menyediakan pilihan anggota dari tim kegiatan dan Koord yang ditunjuk, kolom kendaraan dan penginapan terpisah, serta pemilih waktu WIB. Isian lama tetap dapat dibaca.
- Tim mengajukan dokumen langsung. Pemeriksa ditentukan dari jenis dokumen. Manager Program dan Tim MEL dapat menyetujui atau meminta revisi dokumen proyek pada kedua tahap. Dokumen Keuangan, termasuk PJUM, tetap diperiksa Tim Keuangan. Revisi menyimpan catatan dan pengajuan ulang membuat versi baru.
- Setiap tahap memerlukan satu persetujuan dari Manager Program atau Tim MEL. Pengesahan Direktur Eksekutif tetap berlaku untuk tahap yang mewajibkannya. Migrasi mempertahankan riwayat dan melanjutkan tahap lama yang dokumennya lengkap serta sudah disetujui Manager Program.
- Pratinjau formulir, PDF, foto, dan dokumen Office dibuka dari versi yang diperiksa. DOCX dan XLSX tampil sebagai PDF jika konversi LibreOffice berhasil. Jika konverter tidak tersedia, aplikasi menampilkan teks dan tabel Word atau sel Excel langsung di laman. Pratinjau Excel ini memuat hingga 8 lembar, 150 baris, dan 40 kolom pertama per lembar. Untuk pratinjau PDF Office di Laragon, isi `OFFICE_PREVIEW_BINARY` dengan jalur LibreOffice, misalnya `OFFICE_PREVIEW_BINARY="C:/Program Files/LibreOffice/program/soffice.com"`. Docker sudah menyediakan LibreOffice.
- Setelah tahap Sebelum Kegiatan disetujui, tim atau Manager Program dapat memulai kegiatan, lalu menandai akhir pelaksanaan untuk membuka tahap Sesudah Kegiatan. Kegiatan berstatus **Selesai** setelah persetujuan tahap Sesudah Kegiatan.
- Dasbor menampilkan pekerjaan yang perlu ditangani, status kegiatan, kelengkapan tiap tahap, penanggung jawab, dan tenggat. Catatan keputusan dokumen dan keputusan tahap tersimpan terpisah.
- Direktur Utama, Manager Program, Tim MEL, dan Kepala Program Kerja memiliki visualisasi monitoring. Filter proyek berlaku untuk ketiga diagram dan mengikuti akses masing-masing akun. Diagram status menghitung kegiatan. Diagram persetujuan menghitung tahap yang sudah dibuka. Diagram dokumen membandingkan jumlah yang disetujui dengan seluruh dokumen wajib sebelum dan sesudah kegiatan, termasuk dokumen pada tahap yang belum dibuka.

## Pengujian

Gunakan database khusus `agi_test`. Compose menjalankan MySQL pengujian sebagai layanan terpisah dengan volume sementara. Pengujian Laravel dapat membuat ulang skema database tersebut.

```bash
cp -n .env.testing.example .env.testing
docker compose run --rm --no-deps app php artisan key:generate --env=testing
docker compose --profile test up -d --wait mysql-test
docker compose run --rm --no-deps app php artisan test
npm run typecheck
npm run build
```

Untuk memperbarui instalasi yang sudah berjalan, terapkan migrasi dengan `php artisan migrate` dan bangun ulang aset dengan `npm run build`. Pengguna Docker perlu membangun ulang image PHP dengan `docker compose up -d --build app` untuk menaikkan batas total unggahan dokumentasi.

Jika menjalankan pengujian tanpa Docker, arahkan `.env.testing` ke MySQL pengujian dan buat database khusus bernama `agi_test` dengan pengguna terpisah. Test suite memeriksa nama database dan driver sebelum migrasi.

Pengujian mencakup login, akses tiap peran, unggah dan pemeriksaan, persetujuan bertahap, riwayat revisi, kegiatan yang tetap independen, serta penolakan akses lintas proyek termasuk tautan unduhan. Alur masuk, pengajuan ulang, pemeriksaan, dan persetujuan juga dijalankan di Chromium pada 1440 × 1000 dan 390 × 844.

## AGI Living Workspace

- Dasbor menyesuaikan isi dengan enam peran yang ada. Filter proyek membatasi ringkasan, antrean, dan diagram pada proyek yang boleh dilihat.
- Diagram status menghitung kegiatan. Posisi persetujuan menghitung tahap yang sudah dibuka. Kelengkapan membandingkan dokumen disetujui dengan semua dokumen wajib pada tahap terkait, termasuk tahap yang belum dibuka. Diagram RTL memakai urgensi pada versi terakhir setiap dokumen.
- Pohon proyek menyediakan tautan dari cabang kegiatan ke tahap dan dokumen. Daftar bertingkat tetap tersedia ketika diagram tidak bisa dimuat. Alur sungai di detail kegiatan menandai tahap terbuka, terkunci, dan sudah selesai menggunakan status Laravel.
- Lanskap masuk memakai Three.js dan GSAP secara opsional. Pengguna bisa menjeda lanskap. Gambar WebP tetap tersedia di perangkat kecil, saat pengurangan gerakan aktif, dan jika WebGL tidak dapat dijalankan.

## Aset identitas

`public/brand/lanskap-agi.webp` adalah ilustrasi lanskap yang dibuat untuk antarmuka. Nama organisasi ditampilkan sebagai teks sampai logo resmi tersedia. Untuk menggunakan aset yang telah diizinkan, tempatkan logo di `public/brand/akar-logo.svg` dan foto dokumentasi di `public/brand/dokumentasi-akar.jpg`. Halaman masuk mendeteksi foto tersebut saat dirender.
