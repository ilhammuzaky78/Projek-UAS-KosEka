# Checklist Perbaikan Tampilan Penyewa (Tenant)

Project: `D:\PROJECT UAS`
Terakhir dicek: 6 Desember 2026
Acuan tugas: Anggota 2 — User/Penyewa

---

## Aturan main

- Hanya ubah tampilan di folder `tenant/` dan file khusus tenant:
  - `assets/tenant.css`
  - `includes/tenant_layout.php`
  - `includes/tenant_kos_card.php`
  - `includes/tenant_chat_page.php`
- Jangan ubah logika PHP, query, nama field form, CSRF, redirect, dan fungsi JS yang sudah dipakai.
- Jangan ubah file bersama: `includes/kos_card.php`, `includes/chat_page.php`, folder `admin/`, folder `owner/`, serta halaman publik (`index.php`, `search.php`, `detail.php`, dll).
- Nomor baris di bawah bisa bergeser setelah ada edit; cari berdasarkan potongan kode, bukan hanya nomor.

---

## 1. Peta halaman (semua sudah ada)

| Bagian tugas | File | Status |
|---|---|---|
| Dashboard Penyewa | `tenant/dashboard.php` | Ada, sudah bertema; galeri favorit slider, tanpa kartu statistik & tabel booking |
| Booking Kos | `tenant/booking.php` | Ada, sudah bertema |
| Riwayat Booking | `tenant/bookings.php` | Ada, sudah bertema |
| Detail Booking | `tenant/booking_detail.php` | Ada, link chat sudah diperbaiki |
| Favorit | `tenant/favorites.php` | Ada, sudah bertema |
| Tagihan Pembayaran | `tenant/payments.php` | Ada, sudah bertema |
| Detail Pembayaran | `tenant/payment_detail.php` | Ada, upload sudah diseragamkan |
| Riwayat Pembayaran | `tenant/payment_history.php` | Ada, sudah bertema |
| Review & Rating | `tenant/reviews.php` | Ada, bug JS & judul sudah diperbaiki |
| Profil Penyewa | `tenant/profile.php` | Ada, sudah diperbaiki |
| Tampilan Chat | `tenant/chat.php` | Ada, lewat `includes/tenant_chat_page.php` |

---

## 1b. Navigasi tenant (sidebar kiri)

Navigasi penyewa memakai sidebar vertikal di kiri pada desktop, dan menjadi drawer saat layar kecil (< 992px).

- File shell: `includes/tenant_layout.php`.
- Menu sidebar diambil dari `sidebar_menu()` di `includes/layout.php`.
- Di layar kecil, tombol hamburger membuka drawer sidebar.
- Struktur/CSS sidebar: `.tn-shell`, `.tn-sidebar`, `.tn-nav`, `.tn-nav-label`, `.tn-sidebar-foot` di `assets/tenant.css`.
- Palet warna tenant: merah `#FF0000`, hijau tua `#006400`, beige `#F5F5DC` (variabel `--tn-*` di `assets/tenant.css`).

---

## 2. P1 — Bug yang harus dibereskan dulu

### P1-1. `loadExisting()` tidak ada di Review & Rating

- Lokasi: `tenant/reviews.php:63` (`onchange="loadExisting()"`)
- Gejala: setiap memilih kos di dropdown muncul error JS; fitur "Ubah Ulasan" tidak memuat rating/isi lama.
- Penyebab: fungsi `loadExisting()` tidak pernah didefinisikan.
- Perbaikan:
  1. Siapkan data ulasan lama per kos (sebelum HTML):

```php
<?php
$existing = [];
foreach ($myReviews as $rv) {
    $existing[(int)$rv['kos_id']] = $rv;
}
?>
```

  2. Tambahkan atribut data di setiap `<option>`:

```php
<option value="<?= $o['id'] ?>"
        data-kid="<?= $o['kos_id'] ?>"
        data-rating="<?= isset($existing[(int)$o['kos_id']]) ? (int)$existing[(int)$o['kos_id']]['rating'] : '' ?>"
        data-content="<?= isset($existing[(int)$o['kos_id']]) ? e($existing[(int)$o['kos_id']]['content']) : '' ?>">
  <?= e($o['kname']) ?> (<?= e($o['code']) ?>)
</option>
```

  3. Tambahkan fungsi JS di blok `<script>`:

```js
function loadExisting() {
  const sel = document.querySelector('select[name="booking_id"]');
  const opt = sel.options[sel.selectedIndex];
  const ta = document.querySelector('textarea[name="content"]');
  const asal = parseInt(opt.dataset.rating || '0');
  if (asal) {
    const radio = document.querySelector('input[name="rating"][value="' + asal + '"]');
    if (radio) radio.checked = true;
    drawStars(asal);
    ta.value = opt.dataset.content || '';
  } else {
    const lima = document.querySelector('input[name="rating"][value="5"]');
    if (lima) lima.checked = true;
    drawStars(5);
    ta.value = '';
  }
}
```

- [x] Selesai

Catatan: kalau tidak mau fitur "ubah", alternatifnya hapus `onchange="loadExisting()"` dan ubah judul jadi "Tulis Ulasan". Tapi lebih baik diperbaiki karena judulnya sudah "Tulis / Ubah Ulasan".

---

### P1-2. Link "Chat Pemilik" di Detail Booking salah tujuan

- Lokasi: `tenant/booking_detail.php:53` (`href="chat.php?c=0"`)
- Gejala: membuka percakapan terakhir, belum tentu owner kos tersebut.
- Penyebab: `c=0` tidak menunjuk conversation mana pun; halaman chat lalu memilih conversation pertama.
- Perbaikan yang disarankan (cari/buat conversation berdasarkan `kos_id`, sama seperti `detail.php:50-58`):

Tambahkan di dalam blok `if ($_SERVER['REQUEST_METHOD'] === 'POST')`:

```php
if (($_POST['act'] ?? '') === 'chat') {
    $st = $pdo->prepare('SELECT id FROM conversations
        WHERE tenant_id = ? AND owner_id = ? AND (kos_id = ? OR kos_id IS NULL)');
    $st->execute([$u['id'], $b['owner_id'], $b['kos_id']]);
    $conv = $st->fetch();
    if ($conv) {
        $cid = (int)$conv['id'];
    } else {
        $pdo->prepare('INSERT INTO conversations (tenant_id, owner_id, kos_id) VALUES (?,?,?)')
           ->execute([$u['id'], $b['owner_id'], $b['kos_id']]);
        $cid = (int)$pdo->lastInsertId();
    }
    redirect('tenant/chat.php?c=' . $cid);
}
```

Lalu ganti tombolnya:

```php
<form method="post" class="d-inline">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <button name="act" value="chat" class="btn btn-outline-primary">
    <i class="bi bi-chat-dots"></i> Chat Pemilik
  </button>
</form>
```

- [x] Selesai

Catatan: bagian chat ini koordinasikan dengan anggota 3.

---

### P1-3. Foto kos di kartu tenant bisa 404

- Lokasi: `includes/tenant_kos_card.php:11` (nilai `$photo`) dan `:16` (`<img src=...>`)
- Gejala: foto kos hasil upload owner (`uploads/kos/...`) rusak di dashboard/favorit.
- Penyebab: path relatif tidak diberi `BASE_URL`, sama seperti bug foto profil sebelumnya.
- Perbaikan:

```php
$photo = $row['photo']
    ? (preg_match('#^https?://#', $row['photo']) ? $row['photo'] : BASE_URL . $row['photo'])
    : 'https://images.unsplash.com/photo-1560184897-ae75f418493e?w=600&q=60';
```

- [x] Selesai

Catatan: saat ini seed memakai URL Unsplash, jadi bug belum terlihat. Tetap dibereskan agar aman saat owner upload foto.

---

## 3. P2 — Konsistensi tampilan

### P2-1. Review & Rating belum punya judul halaman

- Lokasi: `tenant/reviews.php:56` (langsung `<div class="row g-3">`)
- Perbaikan: tambahkan sebelum baris tersebut:

```php
<div class="mb-3">
  <h3 class="tn-title mb-1"><i class="bi bi-star"></i> Review & Rating</h3>
  <p class="tn-subtitle mb-0">Bagikan pengalaman Anda dan kelola ulasan yang sudah dikirim.</p>
</div>
```

- [x] Selesai

---

### P2-2. Upload bukti pembayaran masih "Choose File" bawaan

- Lokasi: `tenant/payment_detail.php:55`
- Perbaikan: pakai pola yang sama dengan profil (`tn-photo-edit` sudah ada di CSS):

```php
<label class="tn-photo-edit mb-2">
  <input type="file" name="proof" accept="image/*" class="tn-file-input" required
         onchange="document.getElementById('proofName').textContent = this.files.length ? this.files[0].name : 'Unggah Bukti Transfer'">
  <i class="bi bi-upload"></i> <span id="proofName">Unggah Bukti Transfer</span>
</label>
```

- [x] Selesai

---

### P2-3. Class `w-30` tidak valid

- Lokasi: `tenant/payment_detail.php:44`
- Masalah: Bootstrap 5 hanya punya `w-25`, `w-50`, `w-75`, `w-100`, `w-auto`.
- Perbaikan: ganti `w-30` menjadi `w-25`, atau tambahkan CSS sendiri di `assets/tenant.css`:

```css
body.tenant-theme .w-30 { width: 30% !important; }
```

- [x] Selesai

---

### P2-4. Tabel detail booking belum responsif

- Lokasi: `tenant/booking_detail.php:42` (`<table class="table">`)
- Perbaikan: bungkus dengan `<div class="table-responsive"> ... </div>`.

- [x] Selesai

---

### P2-5. Sidebar tidak menandai halaman aktif dengan benar

- Lokasi: `includes/tenant_layout.php:63` (`$isAct = $cur === $file;`)
- Masalah: parameter `$active` dari `page_start()` diabaikan; `booking.php` dan link publik tidak pernah ter-highlight.
- Perbaikan: gunakan `$active` yang sudah dikirim halaman:

```php
$isAct = ($file === $active);
```

- [x] Selesai

Catatan: `tenant/booking.php:45` mengirim `'dashboard.php'`, jadi saat form booking terbuka menu Dashboard yang aktif. Kalau mau menu lain, ubah nilai itu.

---

### P2-6. Empty state belum seragam

- Lokasi: `tenant/favorites.php:37`, `tenant/reviews.php:98` (masih `alert`)
- Halaman lain memakai `.tn-empty`.
- Perbaikan (opsional, tapi rapi): samakan jadi blok `tn-empty` dengan ikon dan link, misalnya:

```php
<div class="col-12">
  <div class="tn-empty text-center py-5">
    <i class="bi bi-heart fs-3 d-block mb-2"></i>
    Belum ada kos favorit. <a href="<?= BASE_URL ?>search.php">Cari kos sekarang</a>.
  </div>
</div>
```

- [ ] Selesai

---

## 4. P3 — Opsional (kalau ada waktu)

- [ ] Dashboard: tambah ringkasan tagihan terbaru atau notifikasi (sekarang hanya galeri favorit).
- [ ] Detail Pembayaran: preview bukti sebelum submit.
- [ ] Detail Booking: tambah tombol WhatsApp/telepon owner.
- [ ] Review: tombol "Edit" di daftar ulasan yang langsung memilih booking + mengisi form.
- [ ] Chat: pencarian percakapan.
- [ ] Aksesibilitas bintang rating: radio saat ini `d-none`, jadi tidak bisa dipilih lewat keyboard. Bisa diganti `visually-hidden` + focus style.

---

## 5. Verifikasi setelah perubahan

1. Cek sintaks:

```powershell
C:\xampp\php\php.exe -l "D:\PROJECT UAS\tenant\reviews.php"
```

2. Jalankan MySQL:

```powershell
C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:\xampp\mysql\bin\my.ini
```

3. Jalankan server (path ber-spasi harus dikutip):

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8099 -t "D:\PROJECT UAS"
```

4. Login tenant: `sari@koseka.id` / `tenant123`.

5. Cek 11 halaman tenant: harus `200`, ada class `tenant-theme`, tidak ada `Fatal/Warning/Notice`.

```
/tenant/dashboard.php
/tenant/favorites.php
/tenant/bookings.php
/tenant/booking.php?kos=1
/tenant/booking_detail.php?id=1
/tenant/payments.php
/tenant/payment_detail.php?id=1
/tenant/payment_history.php
/tenant/reviews.php
/tenant/profile.php
/tenant/chat.php?c=1
```

6. Regresi cepat: admin (`admin@koseka.id` / `admin123`), owner (`budi@koseka.id` / `owner123`), dan halaman publik harus tetap normal tanpa tema tenant.

7. Hentikan server & MySQL:

```powershell
C:\xampp\mysql\bin\mysqladmin.exe -u root shutdown
```

---

## 6. File khusus tenant (aman diubah)

```
assets/tenant.css                  Tema tenant
includes/tenant_layout.php         Shell/sidebar/topbar tenant
includes/tenant_kos_card.php       Kartu kos tenant
includes/tenant_chat_page.php      Chat tenant
tenant/*.php                       11 halaman tenant
```

---

## 7. Urutan pengerjaan yang disarankan

1. P1-1 `loadExisting` (paling terasa oleh penguji).
2. P1-2 link chat detail booking (koordinasi anggota 3).
3. P1-3 path foto kartu kos.
4. P2-1 judul Review.
5. P2-2 upload bukti pembayaran.
6. P2-3 sampai P2-6 (konsistensi kecil).
7. Jalankan verifikasi di bagian 5.
