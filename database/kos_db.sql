-- ============================================================
--  DATABASE : kos_db
--  Proyek   : Website Pencarian dan Penyewaan Kos (UAS PBP)
--  Import   : phpMyAdmin > Import > pilih file kos_db.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS kos_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kos_db;

DROP TABLE IF EXISTS notifications, activity_logs, messages, conversations, banners,
  site_settings, reports, reviews, payments, bookings, favorites, rooms, kos_facilities,
  kos_photos, kos, facilities, categories, users;

-- ---------------------------- USERS ----------------------------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  role ENUM('admin','owner','tenant') NOT NULL DEFAULT 'tenant',
  photo VARCHAR(255) DEFAULT NULL,
  status ENUM('active','blocked') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------- CATEGORIES --------------------------
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ------------------------- FACILITIES --------------------------
CREATE TABLE facilities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  icon VARCHAR(50) DEFAULT 'check'
) ENGINE=InnoDB;

-- ---------------------------- KOS ------------------------------
CREATE TABLE kos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  category_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  type ENUM('putra','putri','campur') NOT NULL,
  address VARCHAR(255) NOT NULL,
  city VARCHAR(100) NOT NULL,
  province VARCHAR(100) DEFAULT 'DI Yogyakarta',
  description TEXT,
  rules TEXT,
  latitude DECIMAL(10,7) DEFAULT NULL,
  longitude DECIMAL(10,7) DEFAULT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE kos_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kos_id INT NOT NULL,
  photo VARCHAR(255) NOT NULL,
  FOREIGN KEY (kos_id) REFERENCES kos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE kos_facilities (
  kos_id INT NOT NULL,
  facility_id INT NOT NULL,
  PRIMARY KEY (kos_id, facility_id),
  FOREIGN KEY (kos_id) REFERENCES kos(id) ON DELETE CASCADE,
  FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------- ROOMS -----------------------------
CREATE TABLE rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kos_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  facilities VARCHAR(255) DEFAULT NULL,
  photo VARCHAR(255) DEFAULT NULL,
  status ENUM('available','occupied','maintenance') NOT NULL DEFAULT 'available',
  FOREIGN KEY (kos_id) REFERENCES kos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------- FAVORITES ---------------------------
CREATE TABLE favorites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  kos_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_fav (user_id, kos_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (kos_id) REFERENCES kos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------- BOOKINGS ---------------------------
CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  tenant_id INT NOT NULL,
  kos_id INT NOT NULL,
  room_id INT NOT NULL,
  checkin_date DATE NOT NULL,
  duration INT NOT NULL DEFAULT 1,
  duration_type ENUM('bulan','tahun') NOT NULL DEFAULT 'bulan',
  total_price DECIMAL(12,2) NOT NULL,
  status ENUM('pending','approved','rejected','active','finished','cancelled') NOT NULL DEFAULT 'pending',
  note VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (kos_id) REFERENCES kos(id) ON DELETE CASCADE,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -------------------------- PAYMENTS ---------------------------
CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_no VARCHAR(30) NOT NULL UNIQUE,
  booking_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  method ENUM('transfer','cash') NOT NULL DEFAULT 'transfer',
  status ENUM('unpaid','pending','paid','failed') NOT NULL DEFAULT 'unpaid',
  proof VARCHAR(255) DEFAULT NULL,
  bank_info VARCHAR(100) DEFAULT NULL,
  paid_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------- REVIEWS ---------------------------
CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kos_id INT NOT NULL,
  user_id INT NOT NULL,
  rating TINYINT NOT NULL DEFAULT 5,
  content TEXT NOT NULL,
  reply TEXT DEFAULT NULL,
  status ENUM('published','hidden') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kos_id) REFERENCES kos(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------- REPORTS ---------------------------
CREATE TABLE reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reporter_id INT NOT NULL,
  target_type ENUM('kos','user','review') NOT NULL,
  target_id INT NOT NULL,
  type VARCHAR(50) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('new','processing','resolved','rejected') NOT NULL DEFAULT 'new',
  admin_note VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------ CHAT / MESSAGES ----------------------
CREATE TABLE conversations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT NOT NULL,
  owner_id INT NOT NULL,
  kos_id INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_conv (tenant_id, owner_id, kos_id),
  FOREIGN KEY (tenant_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (kos_id) REFERENCES kos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT NOT NULL,
  sender_id INT NOT NULL,
  body TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------- BANNERS -----------------------------
CREATE TABLE banners (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  image VARCHAR(255) DEFAULT NULL,
  link VARCHAR(255) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------- SITE SETTINGS -------------------------
CREATE TABLE site_settings (
  k VARCHAR(50) PRIMARY KEY,
  v TEXT
) ENGINE=InnoDB;

-- ----------------------- ACTIVITY LOGS -------------------------
CREATE TABLE activity_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  action VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------- NOTIFICATIONS -------------------------
CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  body VARCHAR(255) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
--  DATA AWAL
-- ============================================================
-- Password: admin@koseka.id = admin123 | budi/siti = owner123
--           sari/andi/rina = tenant123
INSERT INTO users (id, name, email, password, phone, role, status) VALUES
(1,'Admin KosEka','admin@koseka.id','$2y$12$ChmxNDL2Zvi4.66.xh8RvOzKlLtfQbffmYtpQSno6Ayr8ygrRECg6','081200000001','admin','active'),
(2,'Budi Santoso','budi@koseka.id','$2y$12$KQKk6Q0xwdOGwxqjN/vwouee3liX/Fq/pxE1NhjuWehQKRJze8OBK','081300000002','owner','active'),
(3,'Siti Rahayu','siti@koseka.id','$2y$12$KQKk6Q0xwdOGwxqjN/vwouee3liX/Fq/pxE1NhjuWehQKRJze8OBK','081300000003','owner','active'),
(4,'Sari Dewi','sari@koseka.id','$2y$12$5oR9FavThvsBvXofBemnXO8RzUsjhmi8RK3awmPfxfm93uSihSfa.','081400000004','tenant','active'),
(5,'Andi Wijaya','andi@koseka.id','$2y$12$5oR9FavThvsBvXofBemnXO8RzUsjhmi8RK3awmPfxfm93uSihSfa.','081400000005','tenant','active'),
(6,'Rina Maharani','rina@koseka.id','$2y$12$5oR9FavThvsBvXofBemnXO8RzUsjhmi8RK3awmPfxfm93uSihSfa.','081400000006','tenant','active');

INSERT INTO categories (id, name) VALUES
(1,'Kos Regular'),(2,'Kos Eksklusif'),(3,'Apartemen'),(4,'Kos Harian');

INSERT INTO facilities (id, name, icon) VALUES
(1,'AC','fan'),(2,'WiFi','wifi'),(3,'Kamar Mandi Dalam','droplet'),(4,'Kamar Mandi Luar','droplet-half'),
(5,'Dapur','egg-fried'),(6,'Parkir Motor','scooter'),(7,'Parkir Mobil','car-front'),
(8,'Lemari','box'),(9,'Kasur','bed'),(10,'Meja Belajar','table'),
(11,'Area Cuci','washer'),(12,'Listrik Termasuk','lightning'),(13,'TV','tv'),
(14,'CCTV','camera-video'),(15,'Keamanan 24 Jam','shield-lock');

INSERT INTO kos (id, owner_id, category_id, name, type, address, city, province, description, rules, latitude, longitude, status) VALUES
(1,2,1,'Kos Putra Griya Asri','putra','Jl. Kaliurang KM 5 No. 21','Yogyakarta','DI Yogyakarta','Kos putra strategis dekat kampus UGM, lingkungan bersih dan aman.','Dilarang merokok, tamu maksimal sampai pukul 22.00.',-7.7622200,110.4138000,'approved'),
(2,2,1,'Kos Putri Melati Indah','putri','Jl. Affandi No. 88','Yogyakarta','DI Yogyakarta','Kos putri nyaman dekat jalan Malioboro, fasilitas lengkap.','Khusus perempuan, dilarang hewan peliharaan.',-7.7955800,110.3694900,'approved'),
(3,3,2,'Kos Campur Sakura','campur','Jl. Gejayan No. 45','Yogyakarta','DI Yogyakarta','Kos eksklusif gaya apartemen, fasilitas modern.','Dilarang merokok di dalam kamar.',-7.7714800,110.4144700,'approved'),
(4,3,1,'Kos Putra Ungu Solo','putra','Jl. Slamet Riyadi No. 210','Surakarta','Jawa Tengah','Kos putra di jantung kota Solo, akses transportasi mudah.','Tamu melapor ke penjaga.',-7.5754890,110.8243200,'approved'),
(5,3,3,'Kos Putri Anggrek Premium','putri','Jl. Ring Road Utara No. 7','Yogyakarta','DI Yogyakarta','Kos putri premium dengan fasilitas mewah, dekat UII dan UMY.','Khusus mahasiswi / pekerja perempuan.',-7.7431000,110.4090000,'pending');

INSERT INTO kos_facilities (kos_id, facility_id) VALUES
(1,2),(1,3),(1,6),(1,8),(1,9),(1,10),(1,11),(1,12),
(2,1),(2,2),(2,3),(2,6),(2,8),(2,9),(2,12),(2,14),
(3,1),(3,2),(3,3),(3,5),(3,6),(3,7),(3,13),(3,14),(3,15),
(4,2),(4,4),(4,6),(4,8),(4,11),(4,12),
(5,1),(5,2),(5,3),(5,7),(5,13),(5,14),(5,15);

INSERT INTO rooms (id, kos_id, name, price, facilities, status) VALUES
(1,1,'Kamar 101',750000,'Kasur, Lemari, Meja','occupied'),
(2,1,'Kamar 102',750000,'Kasur, Lemari, Meja','available'),
(3,1,'Kamar 103 (AC)',1000000,'AC, Kasur, Lemari, Meja','available'),
(4,2,'Kamar 201',850000,'AC, Kasur, Lemari','available'),
(5,2,'Kamar 202',850000,'AC, Kasur, Lemari','available'),
(6,3,'Kamar Deluxe',1500000,'AC, TV, Kasur, Lemari','available'),
(7,3,'Kamar Standar',1100000,'Kasur, Lemari, Meja','available'),
(8,4,'Kamar 1A',600000,'Kasur, Lemari','available'),
(9,4,'Kamar 1B',600000,'Kasur, Lemari','occupied'),
(10,5,'Kamar VIP',2000000,'AC, TV, Kasur, Lemari','available');

INSERT INTO favorites (user_id, kos_id) VALUES (4,2),(5,1);

INSERT INTO bookings (id, code, tenant_id, kos_id, room_id, checkin_date, duration, total_price, status, note) VALUES
(1,'BK-2026001',4,1,1,'2026-07-01',3,2250000,'active','Sudah mulai menghuni'),
(2,'BK-2026002',5,2,4,'2026-12-01',2,1700000,'pending','Minta kamar dekat tangga');

INSERT INTO payments (id, invoice_no, booking_id, amount, method, status, bank_info, paid_at) VALUES
(1,'INV-2026001',1,2250000,'transfer','paid','BCA 1234567890 a.n. Budi Santoso','2026-06-25 10:30:00'),
(2,'INV-2026002',2,1700000,'transfer','unpaid','BCA 1234567890 a.n. Budi Santoso',NULL);

INSERT INTO reviews (id, kos_id, user_id, rating, content, reply) VALUES
(1,1,4,5,'Kosnya bersih, pengelurannya ramah, WiFi kencang. Recommended!','Terima kasih Sari, senang bisa membantu.'),
(2,3,5,4,'Fasilitas lengkap, lokasi strategis. Harga sepadan.','Terima kasih atas masukannya.');

INSERT INTO reports (reporter_id, target_type, target_id, type, description, status) VALUES
(4,'kos',5,'Informasi tidak sesuai','Foto kos 5 tidak sesuai dengan deskripsi.','new');

INSERT INTO conversations (id, tenant_id, owner_id, kos_id) VALUES (1,4,2,1);

INSERT INTO messages (conversation_id, sender_id, body) VALUES
(1,4,'Bang, kamar 103 masih tersedia untuk bulan depan?'),
(1,2,'Masih mas, silakan bisa booking lewat website ya.');

INSERT INTO banners (title, link, is_active) VALUES
('Promo Bulan Ini — Gratis Biaya Administrasi','search.php',1);

INSERT INTO site_settings (k, v) VALUES
('site_name','KosEka'),
('site_tagline','Cari dan sewa kos favoritmu dengan mudah'),
('site_desc','KosEka adalah platform pencarian dan penyewaan kos yang menghubungkan pemilik kos dengan penyewa di seluruh Indonesia.'),
('contact_email','support@koseka.id'),
('contact_phone','0812-0000-0000'),
('help_content','1. Daftarkan akun sebagai penyewa atau pemilik kos.\n2. Pemilik kos mendaftarkan properti dan menunggu verifikasi admin.\n3. Penyewa mencari kos, memfavoritkan, lalu mengajukan booking.\n4. Pemilik menyetujui booking, tagihan otomatis dibuat.\n5. Penyewa membayar dan mengunggah bukti transfer.\n6. Pemilik mengonfirmasi pembayaran, penyewaan dimulai.'),
('notif_enabled','1');

INSERT INTO activity_logs (user_id, action) VALUES
(1,'Admin menyetujui publikasi Kos Putra Griya Asri'),
(2,'Pemilik menambahkan data kos baru: Kos Putra Griya Asri'),
(4,'Penyewa membuat booking BK-2026001'),
(4,'Penyewa melakukan pembayaran INV-2026001'),
(6,'Pengguna baru mendaftar sebagai penyewa');

INSERT INTO notifications (user_id, title, body) VALUES
(4,'Pembayaran Lunas','Pembayaran INV-2026001 telah dikonfirmasi pemilik.'),
(2,'Booking Baru','Booking BK-2026002 menunggu persetujuan Anda.');
