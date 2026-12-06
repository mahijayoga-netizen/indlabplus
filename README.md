# IndLab+

## Menjalankan aplikasi

1. Jalankan **Apache** dan **MySQL** melalui XAMPP.
2. Buat database `db_peminjaman_lab` di phpMyAdmin. Untuk database kosong, impor [database_schema.sql](./database_schema.sql) terlebih dahulu, lalu [catalog_setup.sql](./catalog_setup.sql). Untuk database lama, cukup impor `catalog_setup.sql`; skrip ini menambahkan penugasan lab Aslab, foto katalog, dan dukungan beberapa slot jadwal, lalu memasukkan data katalog tanpa menimpa data yang sudah ada.
3. Salin aset foto katalog bersama aplikasi; foto berada di `assets/catalog/`.
4. Buka `http://localhost/indlab-plus/`.
5. Jika belum memiliki akun Student Employment, pilih **Buat akun SE pertama**. Setup ini hanya bisa dibuka dari komputer lokal dan ditutup otomatis setelah akun SE pertama dibuat.
6. Masuk sebagai SE untuk memeriksa inventori, mengisi kapasitas/status ruangan, memperbarui stok alat setelah pemeriksaan, dan membuat akun Aslab.
7. Mahasiswa dapat mendaftar dari halaman login Mahasiswa. Akun Aslab dan SE tidak dapat didaftarkan secara publik.

Katalog awal berisi 6 laboratorium, 13 ruangan, 12 jenis alat, dan foto yang tersedia pada PDF. Kapasitas ruangan tidak dicantumkan dalam PDF sehingga ditandai **Belum diisi**. Stok tersedia dan kondisi alat juga perlu diverifikasi oleh pengelola; entri katalog tidak langsung dapat dipesan sebelum diverifikasi.

## Alur role

- **Mahasiswa:** jelajahi katalog bergambar, pilih lab dengan filter yang langsung diterapkan, lihat detail ruangan saat ruangan dipilih, serta ajukan booking dari satu lab. Pilihan Aslab mengikuti lab fasilitas; pilih jadwal melalui kontrol jam WIB, koordinasikan, lalu pantau status.
- **Aslab:** konfirmasi atau tolak pengajuan, teruskan ke SE, catat serah terima, dan periksa jumlah alat baik/rusak/hilang saat pengembalian.
- **Student Employment (SE):** setujui/tolak booking yang telah dikonfirmasi Aslab, kelola stok/kondisi/ruangan, buat akun Aslab, serta tindak lanjuti laporan kondisi.

Setiap akun Aslab harus ditugaskan ke laboratorium. Akun Aslab lama yang belum memiliki lab dapat diperbarui pada tabel **Akun Aslab**; pengajuan booking lama hanya dapat memilih fasilitas dari satu lab dan Aslab yang ditugaskan ke lab tersebut.

Stok alat dicadangkan saat booking disetujui. Unit yang kembali baik dikembalikan ke stok, unit rusak tetap tidak tersedia sampai ditindaklanjuti, dan unit hilang dikeluarkan dari total inventori. Booking ruangan memeriksa bentrok untuk setiap slot jadwal.

Halaman jadwal menampilkan booking aktif lintas mahasiswa dalam minggu kerja (Senin–Jumat), menggunakan zona waktu WIB. Formulir booking memakai pemilih jam (WIB), hanya mengizinkan fasilitas dari satu lab per pengajuan, dan menampilkan Aslab sesuai lab tersebut. Gunakan navigasi minggu sebelumnya/berikutnya untuk melihat jadwal pada tanggal lain.

## Koneksi database

Default XAMPP: host `localhost`, database `db_peminjaman_lab`, user `root`, password kosong. Untuk hosting, salin [database.local.php.example](./database.local.php.example) menjadi `database.local.php`, lalu isi host, nama database, user, dan password sesuai panel hosting. File `database.local.php` diabaikan Git dan tidak boleh diunggah ke repository. Environment variable `INDLAB_DB_HOST`, `INDLAB_DB_NAME`, `INDLAB_DB_USER`, dan `INDLAB_DB_PASSWORD` juga tetap didukung.

## Publikasi melalui GitHub dan hosting

GitHub menyimpan kode sumber, tetapi tidak menjalankan PHP atau menyediakan database MySQL/MariaDB untuk aplikasi ini. Gunakan hosting yang mendukung PHP dan MySQL/MariaDB untuk URL publik.

- Jangan commit file `.env`, `database.local.php`, dump database, backup, atau kredensial hosting. `.gitignore` mengecualikan file konfigurasi dan dump SQL; berkas skema/migrasi aplikasi aman disertakan.
- Buat database dan user database pada hosting, catat hostname yang diberikan panel, lalu gunakan phpMyAdmin hosting.
- Untuk menyiapkan database kosong, pilih database yang baru dibuat lalu impor [database_schema.sql](./database_schema.sql), setelah itu impor [catalog_setup.sql](./catalog_setup.sql). `database_schema.sql` berisi definisi tabel saja, bukan data akun atau booking.
- Jika perlu memindahkan data lokal, ekspor database secara terpisah dari phpMyAdmin XAMPP dan impor ke database hosting yang sudah dibuat. Jangan commit atau unggah dump berisi data ke repository publik.
- Salin `database.local.php.example` menjadi `database.local.php` pada folder aplikasi di hosting, lalu isi nilai dari panel database. Jangan gunakan `localhost` kecuali panel hosting memang menyebutkannya.
- Nilai default XAMPP di atas bukan untuk hosting produksi.
- Hosting gratis cocok untuk demo, tetapi periksa kebijakan penyimpanan, backup, HTTPS, dan data penggunanya sebelum memindahkan data akun atau booking yang sebenarnya.
- `setup_se.php` hanya mengizinkan pembuatan akun SE pertama dari komputer server. Siapkan akun SE sebelum memindahkan database, atau gunakan prosedur admin bootstrap yang aman di hosting.
