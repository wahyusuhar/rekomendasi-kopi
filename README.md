# Sistem Rekomendasi Kopi Personal

Aplikasi web untuk penelitian "Recommendation Personalized Coffee Berbasis Profil Sensori dan Segmentasi Konsumen Menggunakan Metode Weighted Cosine Similarity". Responden mengisi profil dan selera rasa lewat HP, sistem menentukan segmennya dan mengurutkan kopi dengan Weighted Cosine Similarity, lalu responden mengisi kuesioner kepuasan. Admin mengelola data kopi, nilai sensori dari penilai, bobot segmen, butir kuesioner, dan melihat rekap.

Penelitian dilakukan di UPTD Balai Latihan Kerja (BLK) Kabupaten Wonosobo dengan kopi lokal Wonosobo. Data awal (10 kopi, penilai dan nilai sensorinya, bobot segmen, butir kuesioner) ada di `data/data-awal.json` dan dimuat oleh seeder.

Teknologi: Laravel 13, Livewire 4, Tailwind CSS 4, Chart.js, MySQL/MariaDB.

## Kebutuhan sistem

- PHP 8.4 atau lebih baru, dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, dan `zip` aktif di `php.ini`.
- Composer 2.
- Node.js 22 LTS (minimal 20.19) beserta npm.
- MySQL atau MariaDB. MariaDB bawaan XAMPP sudah cukup.

### Catatan PHP XAMPP

XAMPP membawa PHP sendiri (misalnya `C:\xampp\php`) yang versinya bisa lebih lama dari 8.4. Jika PATH masih menunjuk ke PHP itu, `composer install` dan `php artisan` akan gagal dengan pesan seperti:

```
Your Composer dependencies require a PHP version ">= 8.4.1". You are running 8.2.x.
```

Cara mengatasinya:

1. Pasang PHP 8.4 terpisah, misalnya di `C:\php84`, lalu aktifkan ekstensi di atas pada `C:\php84\php.ini`.
2. Buka Edit the system environment variables, pilih Environment Variables, lalu pada `Path` letakkan `C:\php84` di atas folder PHP XAMPP (atau hapus folder PHP XAMPP dari `Path`).
3. Tutup lalu buka lagi terminal, kemudian cek dengan `php -v`.

Dari XAMPP cukup jalankan MySQL lewat XAMPP Control Panel. Aplikasi dijalankan dengan `php artisan serve`, bukan lewat Apache XAMPP, karena Apache XAMPP memakai PHP bawaannya.

## Instalasi dari nol

Jalankan di folder proyek:

```
composer install
npm install
copy .env.example .env
php artisan key:generate
```

Buat database kosong bernama `rekomendasi_kopi` (misalnya lewat phpMyAdmin di `http://localhost/phpmyadmin`). Cek bagian database di `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rekomendasi_kopi
DB_USERNAME=root
DB_PASSWORD=
```

Lalu buat tabel, isi data awal, dan siapkan tampilan:

```
php artisan migrate --seed
php artisan storage:link
npm run build
```

`migrate --seed` membuat akun admin bawaan dan memuat isi `data/data-awal.json`. `storage:link` diperlukan agar foto kopi yang diunggah bisa tampil.

## Menjalankan

### Di laptop saja

```
php artisan serve
```

Buka `http://localhost:8000` untuk halaman responden dan `http://localhost:8000/admin` untuk admin.

Saat mengubah tampilan, `npm run dev` bisa dijalankan di terminal kedua agar perubahan CSS/JS langsung terlihat. Hentikan `npm run dev` sebelum diakses dari HP (lihat di bawah).

### Diakses dari HP responden (satu WiFi atau hotspot)

1. Laptop dan HP harus terhubung ke jaringan yang sama: WiFi tempat penelitian, hotspot HP, atau hotspot dari laptop.
2. Pastikan `npm run dev` tidak sedang berjalan, lalu jalankan `npm run build`. Selama `npm run dev` aktif, HP mencoba memuat CSS dari `localhost` miliknya sendiri sehingga tampilan berantakan. Jika sudah telanjur, hentikan `npm run dev` lalu hapus file `public/hot`.
3. Jalankan server agar bisa dihubungi dari perangkat lain:

   ```
   php artisan serve --host=0.0.0.0 --port=8000
   ```

4. Lihat IP laptop: jalankan `ipconfig` di Command Prompt, lalu cari baris `IPv4 Address` di bawah adapter `Wireless LAN adapter Wi-Fi` (abaikan adapter VMware atau VirtualBox). Contoh: `192.168.0.102`. Jika laptop yang menjadi hotspot (Mobile hotspot Windows), IP-nya biasanya `192.168.137.1`.
5. Di HP, buka `http://<IP-laptop>:8000`, misalnya `http://192.168.0.102:8000`.

IP laptop bisa berubah setiap kali tersambung ulang ke WiFi, jadi cek lagi sebelum pengujian.

### Izin Windows Firewall

Jika HP tidak bisa membuka halaman padahal laptop bisa, kemungkinan besar port 8000 diblokir Windows Firewall.

- Saat pertama kali `php artisan serve --host=0.0.0.0` dijalankan, Windows biasanya menampilkan dialog untuk `php.exe`. Centang Private networks, lalu pilih Allow access.
- Pastikan jaringan WiFi yang dipakai berstatus Private, bukan Public: Settings, Network & internet, Wi-Fi, pilih jaringan, Network profile type: Private.
- Atau buka izin port 8000 secara manual lewat PowerShell yang dijalankan sebagai Administrator:

  ```
  New-NetFirewallRule -DisplayName "Rekomendasi Kopi 8000" -Direction Inbound -Protocol TCP -LocalPort 8000 -Action Allow -Profile Private
  ```

### Mode debug

`.env` hasil salinan `.env.example` memakai `APP_DEBUG=false`. Dengan nilai ini, jika terjadi kesalahan, responden hanya melihat halaman error berbahasa Indonesia tanpa detail teknis. Biarkan `false` selama pengujian di tempat penelitian.

Saat mencari penyebab kesalahan di laptop, ubah sementara menjadi `APP_DEBUG=true` di `.env`, lalu jalankan `php artisan config:clear` dan muat ulang halaman. Kembalikan ke `false` setelah selesai. Catatan kesalahan juga tersimpan di `storage/logs/laravel.log`.

## Akun admin

Akun bawaan dari seeder:

- Email: `admin@gmail.com`
- Kata sandi: `password`

Ganti kata sandi ini sebelum pengujian asli. Masuk ke admin, buka menu Akun (atau klik nama admin di kanan atas), lalu isi Ganti kata sandi. Di halaman yang sama nama dan email bisa diubah. Semua perubahan meminta kata sandi saat ini.

Jika lupa kata sandi, jalankan di terminal laptop:

```
php artisan admin:password
```

Perintah ini meminta kata sandi baru dua kali. Jika ada lebih dari satu akun, sebutkan emailnya: `php artisan admin:password admin@gmail.com`.

## Alur sistem

### Responden

1. Beranda: judul penelitian dan tombol Mulai.
2. Langkah 1, profil (Kuesioner 1 Bagian A): inisial, usia, jenis kelamin, pekerjaan, frekuensi minum kopi, penyajian favorit, jenis biji favorit.
3. Langkah 2, selera rasa (Kuesioner 1 Bagian B): nilai 1–5 untuk asam, pahit, manis, body, aroma, dan aftertaste. Jawaban langkah 1–2 disimpan di sesi dan baru masuk database saat tombol Lihat rekomendasi ditekan.
4. Langkah 3, hasil: kode responden (misalnya `R-001`), segmen beserta alasannya, daftar Top-N kopi dengan persentase kecocokan dan radar chart, serta tombol Lihat cara menghitung.
5. Langkah 4, kuesioner kepuasan (Kuesioner 2) setelah responden mencicipi kopi. Jika Precision@K aktif, responden juga menandai tiap kopi Cocok atau Tidak cocok. Kuesioner hanya bisa diisi satu kali.
6. Halaman terima kasih.

Responden yang menutup browser bisa kembali lewat Lanjutkan dengan kode di beranda (`/lanjutkan`) dengan memasukkan kode responden dan inisialnya.

### Admin (`/admin`)

- Dashboard: jumlah kopi, penilai, responden, responden yang sudah mengisi kepuasan, distribusi segmen, dan indeks kepuasan keseluruhan.
- Penilai, Kopi, Segmen & Bobot, Kuesioner, Pengaturan: data master (lihat bagian Mengganti data).
- Responden: daftar, detail lengkap (jawaban, skor segmen, similarity semua kopi, langkah perhitungan, jawaban kepuasan), dan hapus.
- Rekap Kepuasan: tabel per butir, per aspek, per segmen, keseluruhan, grafik indeks per butir, dan Precision@K.
- Akun: ganti nama, email, dan kata sandi.

## Letak rumus di kode

Semua perhitungan ada di `app/Services/`. Tidak ada pembulatan di dalam perhitungan; angka hanya dibulatkan saat ditampilkan (4 desimal untuk similarity, 2 desimal untuk persentase). Urutan atribut vektor diambil dari `config/coffee.php`.

| Perhitungan | Service dan method |
|---|---|
| Profil kopi = rata-rata nilai semua penilai | `CoffeeProfileService::profile()`, `profiledCoffees()` |
| Bobot segmen ternormalisasi, w = nilai / Σ nilai | `SegmentWeightService::normalize()`, `weights()`, `forSegment()` |
| Weighted Cosine Similarity | `WeightedCosineService::calculate()`, langkah lengkap di `steps()` |
| Penentuan segmen rule-based | `SegmentationService::determine()`, skor segmen di `score()` |
| Simpan responden, peringkat semua kopi, penanda Top-N | `RecommendationService::createForRespondent()`, `rank()` |
| Rekap kepuasan (butir, aspek, segmen, keseluruhan, kategori) | `SatisfactionRecapService::recap()`, `calculate()`, `summarize()`, `category()` |
| Precision@K | `SatisfactionRecapService::precisionAtK()` |

Contoh hitung manual yang dicocokkan dengan hasil sistem ada di `tests/Unit/Services/`. Semua test dijalankan dengan:

```
php artisan test
```

Test memakai database SQLite di memori, sehingga tidak menyentuh database `rekomendasi_kopi`.

## Mengganti data

Perubahan data master hanya berlaku untuk responden berikutnya. Hasil responden yang sudah tersimpan tidak dihitung ulang; halaman admin menampilkan peringatan jika sudah ada responden.

- **Data kopi**: Admin, Kopi. Tambah atau ubah nama, jenis biji dan asal, metode seduh, catatan, deskripsi, harga, dan foto. Kopi yang sudah masuk hasil rekomendasi responden tidak bisa dihapus.
- **Nilai sensori penilai**: Admin, Kopi, klik nama kopi, lalu Tambah nilai. Satu penilai satu baris nilai per kopi. Profil kopi otomatis menjadi rata-rata semua penilai. Kopi tanpa nilai sensori tidak ikut direkomendasikan.
- **Identitas penilai**: Admin, Penilai (nama, instansi / tempat kerja, jabatan, pengalaman, sertifikasi, tanggal penilaian).
- **Bobot segmen**: Admin, Segmen & Bobot, klik Bobot pada segmen, lalu isi nilai kepentingan per penilai. Bobot ternormalisasi tampil di bawah tabel. Di halaman daftar segmen juga bisa diubah atribut penentu, penyajian terkait, dan prioritas yang dipakai untuk menentukan segmen.
- **Butir kuesioner kepuasan**: Admin, Kuesioner. Tambah, ubah, urutkan, aktifkan, atau nonaktifkan butir. Butir yang sudah dijawab tidak bisa dihapus, cukup dinonaktifkan. Rekap hanya menghitung butir aktif.
- **Top-N dan Precision@K**: Admin, Pengaturan. Di sini juga judul penelitian yang tampil di halaman responden.
- **Opsi Kuesioner 1 Bagian A, skala Likert, dan batas kategori kepuasan**: ubah di `config/coffee.php`, lalu jalankan `php artisan config:clear`.

## Mengganti data awal di laptop yang sudah terisi

Jika database di laptop masih berisi data kopi dan penilai lama, ganti dengan isi `data/data-awal.json` tanpa mengosongkan seluruh database:

```
php artisan data:ganti-awal
```

Perintah ini menghapus semua kopi (beserta nilai sensori dan fotonya) dan semua penilai (beserta nilai kepentingan segmennya), lalu memasukkan penilai, kopi, dan nilai kepentingan segmen dari `data/data-awal.json`. Akun admin, segmen, butir kuesioner, dan pengaturan tidak diubah. Sebelum menghapus, perintah menampilkan ringkasan dan meminta konfirmasi. Semua langkah berjalan dalam satu transaksi, jadi jika gagal di tengah jalan tidak ada data yang berubah.

- Jika sudah ada responden, perintah berhenti dan menampilkan jumlahnya, karena rekomendasi mereka merujuk ke kopi lama. Untuk tetap melanjutkan sekaligus menghapus semua responden, rekomendasi, dan jawaban kepuasan mereka, jalankan `php artisan data:ganti-awal --hapus-responden`.
- Tambahkan `--force` untuk melewati konfirmasi.
- Nama segmen di database harus sama dengan nama segmen di `data/data-awal.json`. Jika berbeda, perintah berhenti tanpa mengubah data.

## Membersihkan data percobaan sebelum pengujian asli

1. Masuk ke admin, buka Responden.
2. Klik Hapus semua responden, ketik `HAPUS` (huruf kapital), lalu konfirmasi.

Semua responden beserta hasil rekomendasi dan jawaban kuesioner kepuasannya terhapus. Kode responden berikutnya kembali mulai dari `R-001`. Data kopi, penilai, bobot, butir kuesioner, dan pengaturan tidak berubah.

Responden juga bisa dihapus satu per satu dari daftar atau dari halaman detailnya.

Jangan memakai `php artisan migrate:fresh --seed` untuk membersihkan data percobaan. Perintah itu mengosongkan seluruh database dan mengembalikan semua data master ke isi `data/data-awal.json`, termasuk akun admin dan kata sandi bawaannya.

## Mencetak rekap untuk lampiran

1. Buka Admin, Rekap Kepuasan (atau detail seorang responden di Admin, Responden).
2. Klik Cetak atau tekan Ctrl+P.
3. Pilih printer, atau Save as PDF untuk berkas lampiran. Orientasi Landscape disarankan agar tabel per butir (frekuensi skor 1–5) muat dalam satu lebar halaman.

Saat dicetak, menu samping, header, dan semua tombol disembunyikan. Di bagian atas tercantum judul penelitian dan tanggal cetak. Pada detail responden, langkah perhitungan semua kopi ikut tercetak walaupun di layar sedang tertutup.
