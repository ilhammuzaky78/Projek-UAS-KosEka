# Flowchart Sistem — Website Pencarian dan Penyewaan Kos

Buka `flowchart.html` di browser untuk melihat diagram visual (butuh internet untuk memuat Mermaid CDN).
Sumber diagram Mermaid juga bisa ditempel ke https://mermaid.live untuk diedit/ekspor PNG.

## 1. Flowchart Umum Sistem

```mermaid
flowchart TD
    A[Pengunjung Buka Website] --> B{Sudah Login?}
    B -- Ya --> C{Role?}
    B -- Tidak --> D[Jelajahi Public\nHomepage / Pencarian / Detail Kos]
    D --> E{Ingin Akses Fitur?}
    E -- Ya --> F[Login / Register]
    F --> C
    C -- Admin --> G[Dashboard Admin\nVerifikasi, Kelola User,\nTransaksi, Pengaduan, Review]
    C -- Pemilik --> H[Dashboard Pemilik\nKelola Kos, Kamar,\nBooking, Tagihan, Chat]
    C -- Penyewa --> I[Dashboard Penyewa\nFavorit, Booking,\nBayar, Review, Chat]
```

## 2. Flowchart Pendaftaran & Verifikasi Kos (Pemilik → Admin)

```mermaid
flowchart TD
    A[Pemilik Login] --> B[Tambah Data Kos\n(foto, alamat, fasilitas)]
    B --> C{Validasi Data Lengkap?}
    C -- Tidak --> B
    C -- Ya --> D[Simpan, Status: PENDING]
    D --> E[Admin Memeriksa\nHalaman Verifikasi]
    E --> F{Data Sesuai Ketentuan?}
    F -- Ya --> G[Setujui, Status: APPROVED\nKos tampil di pencarian]
    F -- Tidak --> H[Tolak + Catatan\nStatus: REJECTED]
    H --> I[Pemilik Memperbaiki Data]
    I --> D
    G --> J[Kamar Didaftarkan\nOleh Pemilik]
```

## 3. Flowchart Booking & Pembayaran (Penyewa → Pemilik)

```mermaid
flowchart TD
    A[Penyewa Mencari Kos\nSearch + Filter] --> B[Detail Kos]
    B --> C{Tambah\nFavorit?}
    C -- Ya --> C2[Simpan Favorit]
    C -- Tidak --> D
    B --> D[Pilih Kamar Tersedia]
    D --> E[Isi Tanggal Check-in\n& Durasi Sewa]
    E --> F[Lihat Rincian Biaya]
    F --> G[Kirim Pengajuan Booking\nStatus: PENDING]
    G --> H{Pemilik\nKeputusan}
    H -- Tolak --> I[Status: REJECTED\nSelesai]
    H -- Terima --> J[Status: APPROVED\nTagihan Otomatis Dibuat]
    J --> K[Penyewa Transfer &\nUnggah Bukti Pembayaran]
    K --> L[Status Tagihan: PENDING]
    L --> M{Bukti Valid?}
    M -- Tidak --> N[Status: FAILED\nUnggah Ulang]
    N --> K
    M -- Ya --> O[Status: PAID\nBooking AKTIF,\nKamar Terisi]
    O --> P[Penyewa Memberi\nReview & Rating]
```

## 4. Flowchart Pengaduan (Admin)

```mermaid
flowchart TD
    A[Pengguna Menemukan\nMasalah] --> B[Isi Form Pengaduan\nTarget: kos/user/review]
    B --> C[Status: NEW]
    C --> D[Admin Membuka\nManajemen Pengaduan]
    D --> E{Tindak Lanjut}
    E -- Diproses --> F[Status: PROCESSING]
    F --> G{Selesai?}
    G -- Ya --> H[Status: RESOLVED\n+ Catatan Admin]
    G -- Tidak Valid --> I[Status: REJECTED]
```

## 5. Flowchart Autentikasi

```mermaid
flowchart TD
    A[Form Login] --> B[Cek Email/Username]
    B --> C{Password Cocok?}
    C -- Tidak --> A
    C -- Ya --> D{Status Akun\nAktif?}
    D -- Blokir --> E[Pesan Diblokir]
    D -- Aktif --> F{Role?}
    F -- admin --> G[Redirect /admin]
    F -- owner --> H[Redirect /owner]
    F -- tenant --> I[Redirect /tenant]
```

## 6. ERD Ringkas (Relasi Database)

```mermaid
erDiagram
    users ||--o{ kos : memiliki
    users ||--o{ bookings : mengajukan
    users ||--o{ favorites : menyimpan
    users ||--o{ reviews : menulis
    users ||--o{ reports : melaporkan
    kos ||--o{ rooms : memiliki
    kos ||--o{ kos_photos : berisi
    kos }o--o{ facilities : kos_facilities
    kos }o--|| categories : termasuk
    bookings ||--o{ payments : ditagih
    bookings }o--|| rooms : memesan
    conversations ||--o{ messages : berisi
    users ||--o{ conversations : terlibat
```
