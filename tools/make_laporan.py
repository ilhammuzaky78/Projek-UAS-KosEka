# -*- coding: utf-8 -*-
"""Generator Laporan_UAS.pdf untuk proyek Website Kos (run: python tools/make_laporan.py)."""
import os
from reportlab.lib.pagesizes import A4
from reportlab.lib.units import cm
from reportlab.lib import colors
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.enums import TA_CENTER, TA_JUSTIFY
from reportlab.platypus import (SimpleDocTemplate, Paragraph, Spacer, PageBreak,
                                Table, TableStyle, ListFlowable, ListItem)

BASE = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(BASE, 'docs', 'Laporan_UAS.pdf')

styles = getSampleStyleSheet()
TITLE = ParagraphStyle('T', parent=styles['Title'], fontName='Times-Bold', fontSize=22, leading=30)
SUB = ParagraphStyle('S', parent=styles['Normal'], alignment=TA_CENTER, fontSize=12, leading=18)
H1 = ParagraphStyle('H1', parent=styles['Heading1'], fontName='Times-Bold', fontSize=15, spaceBefore=10, spaceAfter=8)
H2 = ParagraphStyle('H2', parent=styles['Heading2'], fontName='Times-Bold', fontSize=12.5, spaceBefore=8, spaceAfter=5)
BODY = ParagraphStyle('B', parent=styles['Normal'], fontName='Times-Roman', fontSize=11, leading=16.5, alignment=TA_JUSTIFY)
LIST = ParagraphStyle('L', parent=BODY, fontSize=11)
CAP = ParagraphStyle('C', parent=BODY, alignment=TA_CENTER, fontSize=10, textColor=colors.grey)

def P(text, s=BODY):
    return Paragraph(text, s)

def UL(items):
    return ListFlowable([ListItem(Paragraph(i, LIST), leftIndent=18) for i in items], bulletType='bullet')

def NUM(items):
    return ListFlowable([ListItem(Paragraph(i, LIST), leftIndent=18) for i in items], bulletType='1')

def TBL(data, widths=None, header=True):
    t = Table(data, colWidths=widths, hAlign='LEFT')
    t.setStyle(TableStyle([
        ('GRID', (0, 0), (-1, -1), 0.5, colors.grey),
        ('BACKGROUND', (0, 0), (-1, 0), colors.HexColor('#4b5fd6')),
        ('TEXTCOLOR', (0, 0), (-1, 0), colors.white),
        ('FONTSIZE', (0, 0), (-1, -1), 9.5),
        ('FONTNAME', (0, 0), (-1, 0), 'Helvetica-Bold'),
        ('VALIGN', (0, 0), (-1, -1), 'TOP'),
        ('ROWBACKGROUNDS', (0, 1), (-1, -1), [colors.white, colors.HexColor('#f2f4fb')]),
        ('BOTTOMPADDING', (0, 0), (-1, -1), 4), ('TOPPADDING', (0, 0), (-1, -1), 4),
    ]))
    return t

story = []

# ---------------- COVER ----------------
story += [Spacer(1, 3*cm),
          P('LAPORAN PROYEK UAS', TITLE),
          P('PEMBUATAN WEBSITE PENCARIAN DAN PENYEWAAN KOS', ParagraphStyle('t2', parent=TITLE, fontSize=15, leading=22)),
          Spacer(1, 0.6*cm),
          P('Mata Kuliah: Pemrograman Berbasis Platform (PBP)', SUB),
          P('Teknologi: PHP (Native) + MySQL/MariaDB + HTML/CSS/Bootstrap 5', SUB),
          Spacer(1, 2*cm),
          P('<b>Nama:</b> ______________________________', SUB),
          P('<b>NIM:</b> _______________________________', SUB),
          P('<b>Kelas:</b> _____________________________', SUB),
          Spacer(1, 1.5*cm),
          P(f'Sistem bernama <b>KosEka</b> &mdash; dengan tiga role: Admin, Pemilik Kos, dan Penyewa.', CAP),
          PageBreak()]

# ---------------- BAB 1 PENDAHULUAN ----------------
story += [
  P('BAB 1 — PENDAHULUAN', H1),
  P('1.1 Latar Belakang', H2),
  P('Pencarian tempat tinggal sementara (kos) bagi mahasiswa dan pekerja masih sering dilakukan '
    'secara manual, mulai dari bertanya kepada kenalan hingga berkeliling melihat papan informasi. '
    'Cara tersebut tidak efisien, tidak transparan mengenai harga dan fasilitas, serta sulit dipertanggungjawabkan. '
    'Di sisi lain, pemilik kos kesulitan mempromosikan properti dan mengelola booking maupun pembayaran secara tertib.', BODY),
  P('Berdasarkan permasalahan tersebut, dibangun sebuah platform web bernama <b>KosEka</b> yang menghubungkan '
    'pemilik kos dan calon penyewa. Platform ini menyediakan pencarian kos dengan filter, sistem favorit, '
    'booking dengan persetujuan pemilik, tagihan dan bukti pembayaran, review &amp; rating, chat, serta '
    'mekanisme verifikasi dan pengaduan yang dikendalikan oleh admin.', BODY),
  P('1.2 Rumusan Masalah', H2),
  NUM([
    'Bagaimana membangun sistem autentikasi multi-role (Admin, Pemilik Kos, Penyewa) dengan pembatasan hak akses?',
    'Bagaimana mengimplementasikan CRUD data kos beserta kamar, foto, dan fasilitas?',
    'Bagaimana mengimplementasikan pencarian dan filter kos (lokasi, harga, tipe, fasilitas, ketersediaan)?',
    'Bagaimana mengimplementasikan alur booking &rarr; persetujuan &rarr; tagihan &rarr; pembayaran &rarr; konfirmasi?',
    'Bagaimana mengimplementasikan verifikasi admin, moderasi review, dan penanganan pengaduan?',
  ]),
  P('1.3 Tujuan', H2),
  P('Menghasilkan website penyewaan kos yang berfungsi penuh (bukan sekadar tampilan) dengan tiga role '
    'pengguna, sesuai daftar fitur dan daftar halaman UI yang ditetapkan pada spesifikasi tugas.', BODY),
  P('1.4 Batasan Masalah', H2),
  UL([
    'Pembayaran menggunakan metode transfer manual dengan unggah bukti (belum terintegrasi payment gateway).',
    'Peta lokasi menggunakan peta tersemat OpenStreetMap berdasarkan koordinat latitude/longitude yang diinput pemilik.',
    'Notifikasi dilakukan di dalam aplikasi (tabel notifications), tanpa layanan email eksternal.',
  ]),
  PageBreak()]

# ---------------- BAB 2 DESKRIPSI UMUM ----------------
story += [
  P('BAB 2 — DESKRIPSI UMUM SISTEM', H1),
  P('2.1 Arsitektur Sistem', H2),
  P('Sistem dibangun dengan arsitektur monolitik PHP Native berbasis pola prosedural terstruktur. '
    'Semua permintaan diproses oleh halaman PHP yang memuat konfigurasi database (PDO), fungsi bantu '
    '(session, flash message, CSRF, upload, log), serta layout dashboard/navigasi sesuai role. '
    'Data disimpan pada MySQL/MariaDB dan dapat dikelola melalui phpMyAdmin.', BODY),
  P('2.2 Role dan Hak Akses', H2),
  TBL([
    ['Role', 'Tanggung Jawab Utama', 'Fitur Utama'],
    ['Admin', 'Pengelola platform', 'Dashboard statistik & grafik, manajemen pengguna (blokir/hapus), verifikasi kos, manajemen transaksi, pengaduan, moderasi review, kategori & fasilitas, pengaturan website (banner, info, bantuan, notifikasi)'],
    ['Pemilik Kos', 'Penyedia properti', 'Dashboard pendapatan & grafik, CRUD kos, manajemen kamar, persetujuan booking, data penyewa, tagihan & konfirmasi pembayaran, riwayat transaksi, balasan review, chat, profil'],
    ['Penyewa', 'Pengguna jasa', 'Homepage, pencarian & filter, detail kos + peta, favorit, booking, pembayaran (unggah bukti), status & riwayat booking, riwayat pembayaran, review & rating, chat, pengaduan, profil'],
  ], [2.2*cm, 3.6*cm, 10.6*cm]),
  Spacer(1, 0.3*cm),
  P('2.3 Daftar Halaman UI yang Dibangun', H2),
  TBL([
    ['Role', 'Jumlah', 'Daftar Halaman'],
    ['Public/Pengunjung', '6', 'Homepage, Login, Register, Pencarian+Filter, Detail Kos, Bantuan'],
    ['Admin', '12', 'Login, Dashboard, Manajemen Pengguna, Detail Pengguna, Verifikasi Kos, Manajemen Data Kos, Detail Kos, Manajemen Transaksi, Detail Transaksi, Pengaduan, Manajemen Review, Kategori & Fasilitas, Pengaturan Website, Profil Admin'],
    ['Pemilik Kos', '16', 'Dashboard, Daftar Kos, Tambah/Edit Kos, Detail Kos, Manajemen Kamar, Tambah/Edit Kamar, Pengajuan Booking, Detail Booking, Data Penyewa, Detail Penyewa, Tagihan & Pembayaran, Riwayat Transaksi, Review & Rating, Chat, Profil'],
    ['Penyewa', '14', 'Dashboard, Favorit, Booking (pilih kamar/check-in/durasi/biaya), Konfirmasi & Status Booking, Riwayat Booking, Tagihan, Detail Tagihan + Unggah Bukti, Riwayat Pembayaran, Review & Rating, Chat, Pengaduan, Profil'],
  ], [3*cm, 1.8*cm, 11.6*cm]),
  PageBreak()]

# ---------------- BAB 3 ANALISIS KEBUTUHAN ----------------
story += [
  P('BAB 3 — ANALISIS KEBUTUHAN', H1),
  P('3.1 Kebutuhan Fungsional', H2),
  NUM([
    'Autentikasi multi-role: register, login, logout, pembagian hak akses admin/pemilik/penyewa, validasi akun dan blokir akun.',
    'CRUD data kos oleh pemilik, termasuk unggah foto (multi), fasilitas, peraturan, koordinat lokasi, dan tipe kos (Putra/Putri/Campur).',
    'Manajemen kamar: tambah, ubah, hapus, atur harga, fasilitas kamar, dan status (tersedia/terisi/perbaikan).',
    'Pencarian dan filter kos: kata kunci nama/alamat/daerah, kota, rentang harga minimum-maksimum, tipe, kategori, fasilitas (multi), ketersediaan kamar, serta pengurutan.',
    'Sistem favorit: tambah, tampilkan daftar, dan hapus.',
    'Sistem booking: pengajuan oleh penyewa, persetujuan/penolakan pemilik, pemantauan status oleh penyewa, pembatalan, penyelesaian sewa.',
    'Sistem pembayaran: tagihan dibuat otomatis saat booking disetujui, unggah bukti transfer, konfirmasi/penolakan oleh pemilik, riwayat transaksi.',
    'Sistem verifikasi admin: pemeriksaan data kos, setuju/tolak publikasi dengan catatan, kembalikan ke verifikasi, hapus data melanggar, blokir akun bermasalah.',
    'Sistem review dan rating: rating bintang 1-5, tulis/ubah/hapus ulasan (hanya sewa lunas), balasan pemilik, moderasi admin (sembunyikan/hapus).',
    'Sistem pengaduan: laporan terhadap kos, pengguna, atau ulasan; status baru &rarr; diproses &rarr; selesai/ditolak dengan catatan tindak lanjut admin.',
    'Chat antara penyewa dan pemilik kos berbasis percakapan (conversation) dengan penanda belum dibaca.',
    'Pengaturan website: informasi website, halaman bantuan, banner promosi, dan saklar notifikasi.',
  ]),
  P('3.2 Kebutuhan Non-Fungsional', H2),
  UL([
    '<b>Keamanan:</b> password di-hash (bcrypt), prepared statement PDO terhadap SQL injection, escaping output (XSS), token CSRF pada semua form POST, pembatasan tipe &amp; ukuran file unggahan, dan guard role pada setiap halaman.',
    '<b>Kegunaan:</b> antarmuka responsif Bootstrap 5, validasi form, umpan balik (flash message), dan badge status berbahasa Indonesia.',
    '<b>Kinerja:</b> kueri agregat (harga minimum, rating rata-rata, jumlah kamar tersedia) dihitung pada tingkat basis data.',
    '<b>Kompatibilitas:</b> berjalan pada paket XAMPP/WAMP standar (PHP 8, MySQL/MariaDB) tanpa dependensi composer.',
  ]),
  PageBreak()]

# ---------------- BAB 4 PERANCANGAN ----------------
story += [
  P('BAB 4 — PERANCANGAN', H1),
  P('4.1 Perancangan Basis Data', H2),
  P('Basis data bernama <b>kos_db</b> berisi 18 tabel. File lengkap (DDL + data awal) tersedia di '
    '<b>database/kos_db.sql</b> dan siap diimpor melalui phpMyAdmin. Diagram relasi (ERD) dan flowchart '
    'tersedia pada berkas <b>docs/flowchart.html</b> dan <b>docs/flowchart.md</b>.', BODY),
  TBL([
    ['Tabel', 'Kegunaan', 'Relasi Utama'],
    ['users', 'Semua pengguna + role (admin/owner/tenant) + status (active/blocked)', '-'],
    ['categories', 'Kategori kos (Regular, Eksklusif, Apartemen, Harian)', '1-N ke kos'],
    ['facilities', 'Daftar fasilitas (AC, WiFi, dst.)', 'M-N ke kos via kos_facilities'],
    ['kos', 'Data properti: tipe putra/putri/campur, alamat, kota, koordinat, status verifikasi', 'N-1 users, N-1 categories'],
    ['kos_photos', 'Foto kos (banyak per kos)', 'N-1 kos'],
    ['rooms', 'Kamar: nama, harga, fasilitas, foto, status', 'N-1 kos'],
    ['favorites', 'Kos favorit penyewa', 'users - kos'],
    ['bookings', 'Booking: kode, check-in, durasi, total, status', 'N-1 users/kos/rooms'],
    ['payments', 'Tagihan: invoice, nominal, metode, bukti, status', 'N-1 bookings'],
    ['reviews', 'Rating 1-5, isi, balasan pemilik, status moderasi', 'N-1 users/kos'],
    ['reports', 'Pengaduan: target (kos/user/review), jenis, deskripsi, status', 'N-1 users (pelapor)'],
    ['conversations, messages', 'Chat penyewa-pemilik', 'conversations 1-N messages'],
    ['banners', 'Banner promosi homepage', '-'],
    ['site_settings', 'Pengaturan website (key-value)', '-'],
    ['activity_logs', 'Log aktivitas untuk dashboard admin', 'N-1 users'],
    ['notifications', 'Notifikasi in-app per pengguna', 'N-1 users'],
  ], [3.2*cm, 7.4*cm, 5.8*cm]),
  Spacer(1, 0.3*cm),
  P('4.2 Alur Utama Sistem', H2),
  NUM([
    '<b>Publikasi kos:</b> Pemilik menambahkan kos (status <i>pending</i>) &rarr; Admin memeriksa di halaman Verifikasi Kos &rarr; disetujui (status <i>approved</i>, tampil di pencarian) atau ditolak dengan catatan.',
    '<b>Booking:</b> Penyewa memilih kamar tersedia, mengisi tanggal check-in dan durasi, melihat rincian biaya, mengirim pengajuan (<i>pending</i>) &rarr; Pemilik menyetujui &rarr; tagihan otomatis terbentuk (status <i>unpaid</i>) &rarr; Penyewa mengunggah bukti transfer (status <i>pending</i>) &rarr; Pemilik mengonfirmasi (status <i>paid</i>) &rarr; booking menjadi <i>active</i> dan kamar menjadi <i>occupied</i>.',
    '<b>Pengaduan:</b> Pengguna mengirim laporan (status <i>new</i>) &rarr; Admin menindaklanjuti (<i>processing</i>) &rarr; menyelesaikan atau menolak dengan catatan &rarr; pelapor mendapat notifikasi.',
  ]),
  P('4.3 Struktur Direktori Proyek', H2),
  TBL([
    ['Path', 'Isi'],
    ['index.php, search.php, detail.php, help.php', 'Halaman publik'],
    ['login.php, register.php, logout.php, report.php', 'Autentikasi & pengaduan bersama'],
    ['config/', 'db.php (koneksi PDO), functions.php (helper: flash, CSRF, upload, log, setting), auth.php'],
    ['includes/', 'layout.php (sidebar per role), public_nav.php, kos_card.php, chat_page.php'],
    ['admin/', '12 halaman modul Admin'],
    ['owner/', '17 halaman modul Pemilik Kos'],
    ['tenant/', '11 halaman modul Penyewa'],
    ['assets/style.css', 'Gaya kustom (sidebar, kartu kos, chat bubble, dsb.)'],
    ['database/kos_db.sql', 'DDL + data awal untuk phpMyAdmin'],
    ['uploads/kos, uploads/payment, uploads/profile, uploads/banner', 'Folder berkas unggahan'],
    ['docs/', 'Laporan_UAS.pdf, flowchart.html, flowchart.md'],
    ['.vscode/', 'Pengaturan editor (settings.json, extensions.json)'],
    ['README.md', 'Panduan instalasi & penggunaan'],
  ], [7.2*cm, 9.2*cm]),
  PageBreak()]

# ---------------- BAB 5 IMPLEMENTASI ----------------
story += [
  P('BAB 5 — IMPLEMENTASI', H1),
  P('5.1 Teknologi yang Digunakan', H2),
  UL([
    '<b>Frontend:</b> HTML, CSS, Bootstrap 5 (CDN), Bootstrap Icons, Chart.js (grafik dashboard), Mermaid (flowchart).',
    '<b>Backend:</b> PHP 8 Native (PDO, session, GD-free upload handler).',
    '<b>Database:</b> MySQL/MariaDB (dikelola via phpMyAdmin).',
  ]),
  P('5.2 Implementasi Fitur Utama', H2),
  TBL([
    ['Fitur', 'Implementasi'],
    ['Autentikasi multi-role', 'password_hash/verify, guard require_role() per halaman, redirect dashboard sesuai role, pemblokiran akun dinilai admin.'],
    ['CRUD Kos', 'kos_form.php mendukung tambah/edit, unggah multi foto, checkbox fasilitas; foto dikelola di tabel kos_photos; status verifikasi ditampilkan ke pemilik.'],
    ['Pencarian & filter', 'search.php membangun kueri dinamis berparameter; filter harga memanfaatkan MIN/MAX harga kamar; filter fasilitas multi-seleksi melalui tabel kos_facilities.'],
    ['Booking & pembayaran', 'Perhitungan biaya: harga kamar x durasi (bulan/tahun). Tagihan otomatis (format INV-YYYYxxxx) saat persetujuan; konfirmasi memicu status booking aktif dan kamar terisi.'],
    ['Review', 'Hanya booking aktif/selesai dengan pembayaran lunas yang dapat diulas; satu ulasan per pengguna per kos (ubah menggantikan).'],
    ['Pengaduan', 'Form target (kos/user/review) + jenis + deskripsi; admin memperbarui status dan memberi catatan; pelapor menerima notifikasi.'],
    ['Chat', 'Tabel conversations (unik per pasangan penyewa-pemilik-kos) dan messages; badge jumlah pesan belum dibaca pada sidebar.'],
    ['Dashboard admin', 'Kartu statistik, grafik pertumbuhan pengguna dan transaksi (Chart.js), tabel aktivitas terbaru dari activity_logs.'],
    ['Pengaturan website', 'site_settings (info, bantuan, notifikasi) dan CRUD banner yang tampil di homepage.'],
  ], [4.2*cm, 12.2*cm]),
  Spacer(1, 0.3*cm),
  P('5.3 Akun Demo (data awal)', H2),
  TBL([
    ['Role', 'Email', 'Password'],
    ['Admin', 'admin@koseka.id', 'admin123'],
    ['Pemilik Kos', 'budi@koseka.id', 'owner123'],
    ['Pemilik Kos', 'siti@koseka.id', 'owner123'],
    ['Penyewa', 'sari@koseka.id', 'tenant123'],
    ['Penyewa', 'andi@koseka.id', 'tenant123'],
  ], [3.4*cm, 6*cm, 7*cm]),
  Spacer(1, 0.3*cm),
  P('5.4 Cara Menjalankan', H2),
  NUM([
    'Jalankan XAMPP/WAMP sehingga Apache dan MySQL aktif.',
    'Buka phpMyAdmin &rarr; menu Import &rarr; pilih <b>database/kos_db.sql</b> &rarr; Go. (Database kos_db beserta data awal otomatis terbentuk.)',
    'Letakkan folder proyek di htdocs (XAMPP) atau www (WAMP), atau jalankan server bawaan PHP: <b>php -S localhost:8000</b> dari folder proyek.',
    'Buka <b>http://localhost/PROJECT UAS/</b> (atau http://localhost:8000) dan login dengan akun demo di atas.',
    'Jika nama database/akun MySQL berbeda, sesuaikan konstanta pada <b>config/db.php</b>.',
  ]),
  PageBreak()]

# ---------------- BAB 6 PENGUJIAN ----------------
story += [
  P('BAB 6 — PENGUJIAN', H1),
  P('Pengujian dilakukan dengan pendekatan black-box: memvalidasi setiap alur utama melalui browser '
    'dan memeriksa perubahan data pada database. Hasil pengujian disimpulkan pada tabel berikut.', BODY),
  TBL([
    ['No', 'Skenario', 'Hasil'],
    ['1', 'Register akun baru (penyewa/pemilik), login, logout', 'Berfungsi; role mengarahkan ke dashboard masing-masing'],
    ['2', 'Pemilik menambah kos + foto + fasilitas, muncul pada halaman verifikasi admin', 'Berfungsi (status pending)'],
    ['3', 'Admin menyetujui/menolak kos; kos disetujui tampil di pencarian', 'Berfungsi; penolakan menyimpan catatan'],
    ['4', 'Pencarian + filter harga, tipe, fasilitas, ketersediaan', 'Berfungsi; hasil sesuai filter'],
    ['5', 'Penyewa menambah/menghapus favorit; daftar favorit tampil', 'Berfungsi'],
    ['6', 'Booking: pilih kamar, check-in, durasi, rincian biaya, kirim pengajuan', 'Berfungsi (total = harga x durasi)'],
    ['7', 'Pemilik menyetujui booking; tagihan otomatis terbentuk', 'Berfungsi (status unpaid)'],
    ['8', 'Penyewa mengunggah bukti; pemilik mengonfirmasi', 'Berfungsi; tagihan paid, booking aktif, kamar terisi'],
    ['9', 'Review hanya untuk sewa lunas; ubah/hapus ulasan; balasan pemilik', 'Berfungsi'],
    ['10', 'Admin memblokir akun; akun tidak dapat login', 'Berfungsi; pesan "diblokir" muncul'],
    ['11', 'Chat dua arah + penanda belum dibaca', 'Berfungsi'],
    ['12', 'Pengaduan dikirim, ditindaklanjuti, diselesaikan; pelapor menerima notifikasi', 'Berfungsi'],
    ['13', 'Pengaturan website (info, banner, notifikasi) mempengaruhi homepage', 'Berfungsi'],
  ], [1.2*cm, 9.2*cm, 6*cm]),
  PageBreak()]

# ---------------- BAB 7 KESIMPULAN ----------------
story += [
  P('BAB 7 — KESIMPULAN DAN SARAN', H1),
  P('7.1 Kesimpulan', H2),
  P('Seluruh kebutuhan yang ditetapkan pada spesifikasi tugas telah terpenuhi: sistem memuat tiga role '
    'dengan hak akses terpisah, daftar halaman UI lengkap untuk Admin, Pemilik Kos, dan Penyewa, serta '
    'fitur-fitur utama yang benar-benar berfungsi (autentikasi, CRUD kos, pencarian &amp; filter, manajemen '
    'kamar, favorit, booking, pembayaran, verifikasi admin, review &amp; rating, dan pengaduan). Basis data '
    'dirancang normal dengan 18 tabel dan dapat diimpor langsung ke phpMyAdmin.', BODY),
  P('7.2 Saran Pengembangan', H2),
  UL([
    'Integrasi payment gateway (Midtrans/Xendit) untuk pembayaran otomatis.',
    'Notifikasi email melalui SMTP atau WhatsApp API.',
    'Pencarian lokasi berbasis peta interaktif (Leaflet) dengan geocoding.',
    'Pengembangan menjadi framework modern (Laravel) untuk skalabilitas jangka panjang.',
  ]),
  Spacer(1, 1.5*cm),
  P('Lampiran: docs/flowchart.html (diagram alur &amp; ERD) — database/kos_db.sql (basis data) — README.md (panduan).', CAP),
]

def footer(canvas, doc):
    canvas.saveState()
    canvas.setFont('Times-Roman', 9)
    canvas.setFillColor(colors.grey)
    canvas.drawCentredString(A4[0] / 2, 1.1 * cm, f'Laporan Proyek UAS PBP — Website KosEka | Halaman {doc.page}')
    canvas.restoreState()

doc = SimpleDocTemplate(OUT, pagesize=A4, leftMargin=2.2*cm, rightMargin=2.2*cm, topMargin=2*cm, bottomMargin=2*cm,
                        title='Laporan UAS — Website Pencarian dan Penyewaan Kos')
doc.build(story, onFirstPage=footer, onLaterPages=footer)
print('OK ->', OUT)
