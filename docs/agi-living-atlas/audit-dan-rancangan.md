# AGI Living Atlas

Audit, arsitektur informasi, dan keputusan desain untuk validasi Akar Global Inisiatif. Audit dan uji Laravel menggunakan baseline `1cd1876`. Prototipe terpisah memakai data simulasi. Cabang peninjauan mengikuti `main` pada `b05acd0`, yang sudah memuat perubahan aplikasi setelah baseline audit.

## Audit repositori

| Area | Baseline dan implikasi untuk desain |
| --- | --- |
| Arsitektur | Laravel 12, Blade, Vite, MySQL, dan JavaScript biasa. DM Sans dan Newsreader sudah lokal. Pertahankan stack dan komponen Blade yang bisa dipakai ulang. |
| Data | Program memiliki kegiatan. Kegiatan memiliki tahap Sebelum dan Sesudah, persyaratan dokumen, versi berkas, pemeriksaan versi, dan keputusan tahap. Penugasan Kepala Program Kerja dan Staf Lapangan memakai relasi pengguna–program. |
| Masuk dan akses | Masuk memakai email dan kata sandi, pembatasan percobaan, sesi, CSRF, serta pemeriksaan akun aktif. Hak akses ada di middleware, policy, dan controller. |
| Navigasi | Navigasi sidebar dan breadcrumb mengulang konteks umum. Gunakan navigasi horizontal untuk modul, menu akun untuk administrasi terbatas, dan breadcrumb yang menampilkan program induk atau kegiatan. |
| Dasbor | Antrean dan ringkasan memakai data sesuai cakupan peran. Antrean diurutkan menurut tenggat dan dipaginasi enam baris. Aksi mulai dan akhiri pelaksanaan berada di detail. Untuk direktur, pisahkan pekerjaan yang dipantau dari tindakan yang dapat dilakukan. |
| Program dan kegiatan | Daftar dipaginasi 15 baris dan mendukung pencarian. Detail program memuat tim dan progres kegiatan, tetapi hubungan antarprogram dan kegiatan baru terbaca setelah membuka detail. Tambahkan pohon opsional di atas repositori data yang sama dan pertahankan daftar. |
| Workflow | Tahap Sesudah aktif ketika `ended_at` terisi. Sebelum dan Sesudah masing-masing memerlukan persetujuan Manager Program lalu Manager MEL. Dokumen yang disetujui atau tahap tanpa dokumen yang ditetapkan secara eksplisit menentukan kesiapan keputusan. Lapisan UI menampilkan keadaan tersebut. |
| Dokumen | Versi, pengunduh yang berwenang, catatan, dan alur revisi tersedia. Jenis Program diperiksa Manager Program dan jenis Keuangan oleh Tim Keuangan. Penyimpanan privat dan rute unduh terotorisasi mengembalikan lampiran. Preview inline produksi perlu keputusan tersendiri dengan otorisasi yang setara. |
| Formulir | Form server-rendered memakai validasi Laravel, CSRF, input lama, dan pesan kilat. Tampilkan umpan balik singkat dan kaitkan kesalahan ke bidang terkait. |
| Administrasi | Manager MEL mengelola akun dan batas unggah. Manager Program dan MEL mengatur penugasan. Tidak ada menu administrasi untuk peran lain. |
| Fitur bersyarat | Repository tidak memuat modul indikator Renstra, target–realisasi, koordinat, subprogram, pusat notifikasi, atau ekspor laporan. Dashboard MEL saat ini berfokus pada keputusan tahap dan kelengkapan dokumen. Unduh versi dokumen tersedia. |

Sumber utama [routing](https://github.com/fiqihhamdani/Sistem_Laporan_AGI/blob/1cd18762f59696d6dba06e4f1caa64804dc080c6/routes/web.php), [dasbor](https://github.com/fiqihhamdani/Sistem_Laporan_AGI/blob/1cd18762f59696d6dba06e4f1caa64804dc080c6/app/Http/Controllers/MonitoringController.php), [workflow](https://github.com/fiqihhamdani/Sistem_Laporan_AGI/blob/1cd18762f59696d6dba06e4f1caa64804dc080c6/app/Services/Workflow.php), [dokumen](https://github.com/fiqihhamdani/Sistem_Laporan_AGI/blob/1cd18762f59696d6dba06e4f1caa64804dc080c6/app/Http/Controllers/WorkflowController.php), [kebijakan program](https://github.com/fiqihhamdani/Sistem_Laporan_AGI/blob/1cd18762f59696d6dba06e4f1caa64804dc080c6/app/Policies/ProgramPolicy.php), dan [skema](https://github.com/fiqihhamdani/Sistem_Laporan_AGI/blob/1cd18762f59696d6dba06e4f1caa64804dc080c6/database/migrations/2026_01_01_000000_create_monitoring_tables.php).

## Arsitektur informasi

| Permukaan | Keputusan |
| --- | --- |
| Masuk | Foto editorial dan formulir email serta kata sandi. Pada prototipe, tombol membuka sesi simulasi lokal. |
| Dasbor | Paparkan prioritas peran, agenda, dan lanskap status program. Batang bertumpuk bisa dipilih untuk membuka daftar kegiatan terfilter. Sediakan daftar angka per segmen untuk pembaca layar. |
| Program | Pohon Program → Kegiatan dengan node yang bisa dibuka, panel detail, dan pencarian. Daftar tetap tersedia. Data dokumen dan persetujuan berada di detail kegiatan. |
| Kegiatan | Daftar operasional dengan pencarian, status, program, dan urutan jadwal. Detail kegiatan menampilkan alur Sebelum → Pelaksanaan → Sesudah dan catatan keputusan. |
| Pemeriksaan | Antrean dan detail dokumen dalam satu layar, dengan status, versi, riwayat, dan aksi sesuai peran. PDF prototipe berasal dari berkas contoh repositori. |
| Akun | Pengguna, pengaturan, dan penugasan mengikuti kewenangan. Direktur dan staf tidak mendapat tindakan administrasi. |

| Peran | Prioritas dan tindakan yang diperlihatkan |
| --- | --- |
| Direktur Utama | Perkembangan lintas program, hambatan, dan antrean pantau. Akses baca. |
| Manager Program | Dokumen Program, persetujuan pertama, pengelolaan program/kegiatan dan penugasan. |
| Manager MEL | Persetujuan akhir, penugasan, akun, dan pengaturan. |
| Tim Keuangan | Pemeriksaan versi dokumen Keuangan dan catatan perbaikan. |
| Kepala Program Kerja | Jadwal, status kegiatan, dan kelengkapan berkas pada program penugasan. |
| Staf Lapangan | Pengajuan dan revisi pada program penugasan, termasuk riwayat dan tenggat. |

## Sistem desain

- **Palet** Forest `#173D31`, Dark Forest `#102E25`, Sage `#A8B89A`, Olive `#82966A`, Ivory `#F5F5ED`, Warm White `#FAFAF7`, Stone `#D9DDD5`, Charcoal `#202C27`, Earth `#A48767`, Terracotta `#B6614B`, dan Sand `#E6DDCD`. Warna status punya label teks. Nada teks status memakai pasangan warna yang lebih gelap untuk keterbacaan.
- **Tipografi** Newsreader untuk tajuk dan angka pilihan. DM Sans untuk kontrol, tabel, keterangan, dan label. Ukuran responsif; kepadatan daftar operasional mengikuti ruang kerja.
- **Grid dan material** Skala spasi 4/8 px, kontainer terpusat, grid asimetris, dan komponen berbingkai tipis. Foto hutan lanskap ilustratif dibuat khusus untuk tampilan masuk. Foto itu bukan dokumentasi resmi AGI.
- **Gerak** Pembukaan gambar dan formulir sekali, respons langkah aktif, ekspansi pohon, serta transisi dialog. Mode reduced motion mempertahankan seluruh informasi.
- **Aksesibilitas** Kontrol semantik, label formulir, status terbaca sebagai teks, dialog native beserta fokus, target sentuh, dan alternatif daftar untuk grafik. Verifikasi prototipe dirinci di bagian pengujian.

## Keputusan, batasan, dan risiko integrasi

- Akses langsung ke `akar.or.id` dan URL tayang referensi diblokir jaringan Cloud. Konektor Sites mengonfirmasi judul dan versi referensi, tetapi arsip sumber versi tersebut tidak dapat diakses dari workspace. Rancangan mengikuti arah Living Atlas, palet, dan kebutuhan dalam brief.
- Empat skill repositori resmi memberi panduan referensi visual, struktur UX Laravel, identitas visual, dan aksesibilitas. Panduan terbaru di lampiran kembali menyertakan Design Taste Frontend, yang digunakan untuk hierarki, ritme, fotografi, dan tinjauan visual. Kit executable untuk finish gate tidak tersedia melalui lokasi skill Cloud.
- Grafik prototipe dibuat dengan HTML/CSS dan label native untuk dataset kecil. Struktur program dua tingkat dan tanggal berbasis jadwal cukup untuk eksplorasi. Perluasan Renstra, laporan ekspor, data spasial, dan notifikasi terpusat bergantung pada fitur dan data nyata.
- Integrasi fase berikutnya mempertahankan filter cakupan di server, parameter fase/deep link, CSRF, transaksi dan kunci workflow, otorisasi unduhan, serta keputusan yang ditautkan ke versi dokumen. Preview inline perlu pengujian per peran, jenis berkas, dan penolakan akses sebelum digunakan.
- Cabang `feat/agi-living-atlas-redesign` memuat prototipe, audit, dan tangkapan dasbor untuk validasi. Verifikasi ulang fungsi dan hak akses pada `main` terbaru sebelum mengintegrasikan UI ke Laravel.

## Pengujian

- **Baseline Laravel** MySQL 8.4 dan PHP 8.4. `php artisan test --testsuite=Feature` lulus 7 tes dengan 131 asersi. `npm run build` berhasil. Perintah tes standar berhenti karena konfigurasi menunjuk ke `tests/Unit` yang tidak ada.
- **Prototipe Chromium** 357 kombinasi peran, halaman, dan lebar responsif diuji pada 360, 390, 768, 1024, 1280, 1440, dan 1920 px. Pemeriksaan mencakup overflow horizontal, font lokal, mode reduced motion, dan kesalahan browser. Tangkapan dasbor, masuk, pemeriksaan, dan detail di ponsel ditinjau setelah perbaikan.
- **Alur simulasi** Masuk dan validasi, penelusuran batang status, pohon dan panel detail, Escape dan pemulihan fokus, pencarian, paginasi, preview serta unduh PDF contoh, permintaan revisi, unggah ulang, dua keputusan tahap, pengembalian tahap dengan pilihan dokumen, mulai dan akhiri pelaksanaan, tambah program/kegiatan, penetapan tahap tanpa dokumen, dan pengaturan pengguna.
- **Aksesibilitas otomatis** axe-core tidak menemukan pelanggaran WCAG A/AA pada enam layar yang diuji. Hasil ini mencakup audit otomatis terbatas, belum pengujian dengan pembaca layar atau sertifikasi WCAG.
- **Pengukuran prototipe** HTML mandiri sekitar 501 KiB dengan WebP, font WOFF2, dan contoh PDF tertanam. Aktivitas simulasi berjalan lokal. Core Web Vitals produksi dan regresi UI Laravel setelah integrasi diperiksa pada fase berikutnya.

## Cara meninjau

Unduh [prototipe AGI Living Atlas](agi-living-atlas.html), buka berkas HTML di browser, dan ganti peran melalui **Lihat sebagai**. Coba alur Direktur Utama → batang status program, Manager Program atau Tim Keuangan → **Pemeriksaan**, dan Staf Lapangan → **Pelatihan Manajemen Organisasi**. Untuk melihat halaman masuk, pilih **Halaman masuk** dari menu akun. Perubahan simulasi dikembalikan saat halaman dimuat ulang.
