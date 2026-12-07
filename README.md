# Aliyyah Homestay

Website reservasi homestay berbasis **PHP dan MySQL**. Proyek ini dibuat sebagai **UAS mata kuliah Rekayasa Perangkat Lunak (Semester 4)**.

Pengguna dapat melihat kamar, melakukan reservasi, mengunggah konfirmasi pembayaran, dan memberi ulasan. Admin dapat mengelola data kamar.

## Fitur

**Pengguna**
- Registrasi dan login
- Reset password dengan kode OTP lewat email atau WhatsApp
- Melihat daftar kamar dan galeri
- Reservasi kamar dan konfirmasi pembayaran
- Memberi ulasan (review)
- Halaman akun: edit profil, notifikasi, dan bantuan

**Admin**
- Login admin
- Mengelola data kamar

## Teknologi
- PHP dan MySQL
- HTML, CSS, dan JavaScript
- PHPMailer (pengiriman OTP lewat email)
- Fonnte API (pengiriman OTP lewat WhatsApp)
- XAMPP (Apache dan MySQL) untuk lingkungan lokal

## Struktur proyek
- `ADMIN/` : halaman admin
- `AKUN/` : halaman akun pengguna
- `KAMAR/` : halaman daftar kamar
- `RESERVASI/` : reservasi, pembayaran, dan ulasan
- `database/` : file SQL (struktur tabel dan data kamar serta galeri)
- `PHPMailer/` : library pengiriman email
- `LOGIN.php`, `REGISTRASI.php`, `RESET_PASSWORD.php`, `BERANDA.php`, `KONEKSI.php`

## Cara menjalankan
1. Install **XAMPP**, lalu jalankan **Apache** dan **MySQL**.
2. Salin folder proyek ini ke `C:\xampp\htdocs\aliyyah_homestay`.
3. Buka **phpMyAdmin**, buat database bernama `aliyyah_homestay`, lalu impor file `database/aliyyah_homestay.sql`.
4. Salin `SECRETS.example.php` menjadi `SECRETS.php`, lalu isi email SMTP, sandi aplikasi Gmail, dan token Fonnte milikmu. Fitur OTP hanya berjalan kalau file ini terisi.
5. Buka `http://localhost/aliyyah_homestay/LOGIN.php`.

## Catatan akun
- Akun pengguna dibuat lewat halaman **Registrasi**.
- Akun admin ditambahkan manual lewat phpMyAdmin pada tabel `admin`.

## Catatan pengembangan
- Password masih disimpan apa adanya karena ini proyek tugas. Pengembangan berikutnya: memakai `password_hash()`.
- File SQL hanya berisi struktur tabel serta data kamar dan galeri. Data pengguna, reservasi, dan pembayaran tidak disertakan demi privasi.
- Kredensial email dan WhatsApp disimpan di `SECRETS.php` yang tidak diunggah ke repositori.
