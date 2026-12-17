# KosEka — Website Pencarian dan Penyewaan Kos

Proyek UAS mata kuliah **Pemrograman Berbasis Platform (PBP)**.
Website penyewaan kos dengan **3 role**: Admin, Pemilik Kos, dan Penyewa — fitur berfungsi penuh (bukan hanya tampilan).

## Teknologi

| Bagian    | Teknologi |
|-----------|-----------|
| Frontend  | HTML, CSS, Bootstrap 5 (CDN), Bootstrap Icons, Chart.js |
| Backend   | PHP 8 Native (PDO, Session) |
| Database  | MySQL / MariaDB (dikelola via phpMyAdmin) |
| Dokumentasi | `docs/Laporan_UAS.pdf`, flowchart Mermaid di `docs/` |

## Struktur Proyek

```
PROJECT UAS/
├── index.php            # Homepage (public)
├── search.php           # Pencarian + filter kos
├── detail.php           # Detail kos + peta + review
├── login.php            # Login (semua role)
├── register.php         # Register (penyewa / pemilik)
├── logout.php
├── report.php           # Form pengaduan (penyewa & pemilik)
├── help.php             # Halaman bantuan
├── config/              # Koneksi DB (PDO), helper, auth guard
├── includes/            # Layout sidebar per role, navbar public, komponen
├── admin/               # 12+ halaman modul Admin
├── owner/               # 17 halaman modul Pemilik Kos
├── tenant/              # 14 halaman modul Penyewa
├── assets/style.css     # CSS kustom
├── database/kos_db.sql  # DDL + data awal (import ke phpMyAdmin)
├── uploads/             # Foto kos, bukti bayar, profil, banner
├── docs/                # Laporan PDF + flowchart.html + flowchart.md
├── tools/make_laporan.py# Generator ulang laporan PDF (Python + reportlab)
└── .vscode/             # Pengaturan VS Code
```

## Cara Menjalankan

1. Jalankan **XAMPP/WAMP** (Apache + MySQL). *(Untuk WAMP: klik ikon tray → Start All Services.)*
2. Buka **phpMyAdmin** → tab **Import** → pilih file `database/kos_db.sql` → **Go**.
   Database `kos_db` beserta 18 tabel dan data awal akan otomatis terbentuk.
3. Pindahkan folder proyek ke `htdocs` (XAMPP) atau `www` (WAMP), **atau** jalankan server bawaan PHP:

   ```
   cd "E:\Matkul PBP\PROJECT UAS"
   php -S localhost:8000
   ```

4. Buka `http://localhost/PROJECT%20UAS/` (XAMPP/WAMP) atau `http://localhost:8000`.
5. Jika MySQL Anda memakai user/password berbeda, ubah `DB_USER`/`DB_PASS` di `config/db.php`.

## Akun Demo (bawaan database)

| Role        | Email             | Password  |
|-------------|-------------------|-----------|
| Admin       | admin@koseka.id   | admin123  |
| Pemilik Kos | budi@koseka.id    | owner123  |
| Pemilik Kos | siti@koseka.id    | owner123  |
| Penyewa     | sari@koseka.id    | tenant123 |
| Penyewa     | andi@koseka.id    | tenant123 |
| Penyewa     | rina@koseka.id    | tenant123 |

## Ringkasan Fitur yang Berfungsi

- **Autentikasi multi-role** — register, login, logout, guard hak akses per halaman, validasi & blokir akun.
- **CRUD Data Kos** — pemilik menambah/mengubah/menghapus kos (foto multi, fasilitas, peraturan, koordinat), status verifikasi admin.
- **Pencarian & Filter** — kata kunci, kota, rentang harga, tipe (Putra/Putri/Campur), kategori, fasilitas, ketersediaan kamar, pengurutan.
- **Manajemen Kamar** — tambah/ubah/hapus, harga, fasilitas kamar, status tersedia/terisi/perbaikan.
- **Sistem Favorit** — tambah/hapus/tampilkan.
- **Sistem Booking** — pengajuan penyewa → persetujuan/penolakan pemilik → status dipantau penyewa → pembatalan → selesai.
- **Sistem Pembayaran** — tagihan otomatis saat booking disetujui (format `INV-YYYYxxxx`), unggah bukti transfer, konfirmasi/penolakan pemilik, riwayat transaksi.
- **Verifikasi Admin** — setuju/tolak publikasi dengan catatan, kelola semua kos, blokir/hapus akun bermasalah.
- **Review & Rating** — hanya sewa lunas yang bisa diulas, ubah/hapus, balasan pemilik, moderasi admin.
- **Pengaduan** — laporan kos/pengguna/ulasan, status baru → diproses → selesai, catatan tindak lanjut, notifikasi pelapor.
- **Chat** — percakapan penyewa–pemilik dengan badge belum dibaca.
- **Pengaturan Website** — info website, halaman bantuan, banner promosi, saklar notifikasi.

## Catatan Verifikasi (Hasil Pengujian)

Semua alur telah diuji end-to-end: register → login → tambah kos → verifikasi admin → booking →
persetujuan → tagihan otomatis → unggah bukti → konfirmasi → kamar terisi → review → chat →
pengaduan → penyelesaian. Rincian ada di **Bab 6 Laporan_UAS.pdf**.

## Flowchart & ERD

Buka `docs/flowchart.html` di browser (butuh internet untuk Mermaid CDN), atau lihat sumber
Mermaid di `docs/flowchart.md` yang bisa ditempel ke https://mermaid.live untuk ekspor gambar.
