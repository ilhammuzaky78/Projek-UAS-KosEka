<?php
/**
 * Endpoint Chatbot Asisten Penyewa (khusus role 'tenant').
 * Mengembalikan jawaban berbasis data real dari database (kos, fasilitas,
 * rekomendasi, tagihan/pembayaran, booking, favorit, dan panduan).
 * Tidak mengubah tabel/variabel lain di sistem.
 */
require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in() || (current_user()['role'] ?? '') !== 'tenant') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'reply' => 'Akses ditolak. Fitur chatbot hanya untuk penyewa.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'reply' => 'Metode tidak diizinkan.']);
    exit;
}

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput ?: '', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrfToken = (string)($payload['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
if (!$csrfToken || !hash_equals($_SESSION['csrf'] ?? '', $csrfToken)) {
    http_response_code(419);
    echo json_encode(['ok' => false, 'reply' => 'Sesi tidak valid. Silakan muat ulang halaman.']);
    exit;
}

$u = current_user();
$userId = (int)$u['id'];
$msg = trim((string)($payload['message'] ?? ''));

if ($msg === '') {
    echo json_encode([
        'ok' => true,
        'reply' => 'Halo ' . $u['name'] . '! Ada yang bisa saya bantu? Anda bisa tanya soal rekomendasi kos, fasilitas, tagihan/pembayaran, atau status booking.',
        'links' => [],
        'suggestions' => ['Rekomendasi Kos', 'Cek Tagihan Saya', 'Tanya Fasilitas', 'Status Booking', 'Cara Pembayaran']
    ]);
    exit;
}

$lower = mb_strtolower($msg, 'UTF-8');

/**
 * Helper: parse nominal budget dari pesan (mis. "1 juta", "1.5 jt", "800rb", "1500000").
 */
function cb_parse_budget(string $text): ?int {
    if (preg_match('/(\d+(?:[.,]\d+)?)\s*(juta|jt)\b/i', $text, $m)) {
        $val = (float)str_replace(',', '.', $m[1]);
        return (int)round($val * 1000000);
    }
    if (preg_match('/(\d+(?:[.,]\d+)?)\s*(ribu|rb|k)\b/i', $text, $m)) {
        $val = (float)str_replace(',', '.', $m[1]);
        return (int)round($val * 1000);
    }
    if (preg_match('/\b(\d{1,3}(?:\.\d{3})+|\d{6,8})\b/', $text, $m)) {
        $num = (int)str_replace('.', '', $m[1]);
        if ($num >= 100000) return $num;
    }
    return null;
}

/**
 * Helper: format list kos hasil query menjadi teks + link.
 */
function cb_format_kos_results(array $rows, string $intro): array {
    if (!$rows) {
        return [
            'reply' => "Maaf, saya belum menemukan kos yang sesuai dengan kriteria tersebut. Coba cari dengan kata kunci lain atau lihat semua kos di halaman Pencarian.",
            'links' => [['label' => 'Buka Pencarian Kos', 'url' => BASE_URL . 'search.php']],
            'suggestions' => ['Rekomendasi Kos', 'Kos Murah', 'Tanya Fasilitas']
        ];
    }
    $lines = [$intro];
    $links = [];
    foreach ($rows as $idx => $r) {
        $priceText = $r['min_price'] ? rupiah($r['min_price']) . '/bln' : 'Harga hubungi pemilik';
        $ratingText = !empty($r['avg_rating']) ? ' · ★ ' . number_format((float)$r['avg_rating'], 1) : '';
        $availText = isset($r['avail_rooms']) ? ' · ' . (int)$r['avail_rooms'] . ' kamar tersedia' : '';
        $lines[] = ($idx + 1) . '. ' . $r['name'] . ' (' . ucfirst($r['type']) . ', ' . $r['city'] . ') — ' . $priceText . $ratingText . $availText;
        $links[] = ['label' => 'Lihat ' . $r['name'], 'url' => BASE_URL . 'detail.php?id=' . (int)$r['id']];
    }
    return [
        'reply' => implode("\n", $lines),
        'links' => $links,
        'suggestions' => ['Tanya Fasilitas', 'Cara Booking', 'Cek Tagihan Saya']
    ];
}

$response = null;

// 1. Sapaan
if (preg_match('/^(halo|hai|hi|hello|assalamualaikum|selamat\s+(pagi|siang|sore|malam)|p|permisi)\b/i', $lower)) {
    $response = [
        'reply' => "Halo {$u['name']}! Saya Asisten KosEka.\nSaya bisa membantu Anda:\n• Mencari rekomendasi kos (berdasarkan kota, tipe putra/putri/campur, atau budget)\n• Mengecek fasilitas kos yang tersedia\n• Mengecek tagihan & panduan pembayaran\n• Mengecek status booking Anda\n\nSilakan ketik pertanyaan atau pilih tombol cepat di bawah.",
        'links' => [],
        'suggestions' => ['Rekomendasi Kos', 'Cek Tagihan Saya', 'Tanya Fasilitas', 'Status Booking', 'Cara Pembayaran']
    ];
}

// 2. Pembayaran & Tagihan
elseif (preg_match('/(bayar|pembayaran|payment|tagihan|invoice|lunas|transfer|bukti|rekening|cicil|belum\s+dibayar|unpaid)/i', $lower)) {
    $st = $pdo->prepare("SELECT p.id, p.invoice_no, p.amount, p.status, p.paid_at, k.name kos_name, r.name room_name
        FROM payments p
        JOIN bookings b ON b.id = p.booking_id
        JOIN kos k ON k.id = b.kos_id
        JOIN rooms r ON r.id = b.room_id
        WHERE b.tenant_id = ?
        ORDER BY FIELD(p.status,'unpaid','failed','pending','paid'), p.created_at DESC
        LIMIT 5");
    $st->execute([$userId]);
    $payments = $st->fetchAll();

    $isHowTo = (bool)preg_match('/(cara|bagaimana|gimana|panduan|langkah|tutorial|metode)/i', $lower);

    if ($isHowTo) {
        $reply = "Panduan Pembayaran di KosEka:\n"
               . "1. Buka menu Tagihan (Pembayaran) lalu klik tombol 'Bayar' pada invoice Anda.\n"
               . "2. Transfer sesuai nominal total tagihan ke rekening tujuan pemilik yang tertera di halaman detail.\n"
               . "3. Unggah foto/screenshot bukti transfer (format JPG/PNG, maks 3MB) lalu klik 'Kirim Bukti Pembayaran'.\n"
               . "4. Status berubah menjadi 'Menunggu Konfirmasi' sampai pemilik memverifikasi pembayaran Anda.";
        $links = [['label' => 'Buka Halaman Tagihan', 'url' => BASE_URL . 'tenant/payments.php']];
    } else {
        $unpaidList = array_filter($payments, fn($p) => in_array($p['status'], ['unpaid', 'failed', 'pending'], true));
        if (!$payments) {
            $reply = "Anda belum memiliki tagihan pembayaran saat ini.\nTagihan otomatis muncul setelah booking kos Anda disetujui oleh pemilik.";
            $links = [
                ['label' => 'Lihat Booking Saya', 'url' => BASE_URL . 'tenant/bookings.php'],
                ['label' => 'Cari Kos', 'url' => BASE_URL . 'search.php']
            ];
        } elseif (!$unpaidList) {
            $lines = ["Semua tagihan Anda sudah lunas! Berikut riwayat terbaru:"];
            foreach ($payments as $p) {
                $lines[] = "• {$p['invoice_no']} ({$p['kos_name']} - {$p['room_name']}): " . rupiah($p['amount']) . " — Lunas";
            }
            $reply = implode("\n", $lines);
            $links = [['label' => 'Lihat Riwayat Pembayaran', 'url' => BASE_URL . 'tenant/payment_history.php']];
        } else {
            $statusMap = ['unpaid' => 'Belum Dibayar', 'pending' => 'Menunggu Konfirmasi', 'failed' => 'Gagal/Ditolak', 'paid' => 'Lunas'];
            $lines = ["Berikut status tagihan Anda saat ini:"];
            $links = [];
            foreach ($unpaidList as $p) {
                $stLbl = $statusMap[$p['status']] ?? $p['status'];
                $lines[] = "• {$p['invoice_no']} ({$p['kos_name']} - {$p['room_name']}): " . rupiah($p['amount']) . " [{$stLbl}]";
                $links[] = ['label' => 'Detail ' . $p['invoice_no'], 'url' => BASE_URL . 'tenant/payment_detail.php?id=' . (int)$p['id']];
            }
            $reply = implode("\n", $lines);
        }
    }
    $response = [
        'reply' => $reply,
        'links' => $links,
        'suggestions' => ['Cara Pembayaran', 'Status Booking', 'Rekomendasi Kos']
    ];
}

// 3. Status Booking / Cara Booking
elseif (preg_match('/(booking|pesan|pesanan|sewa|check[\s-]?in|kamar\s+saya|kontrak)/i', $lower)) {
    if (preg_match('/(cara|bagaimana|gimana|panduan|langkah|tutorial)/i', $lower)) {
        $response = [
            'reply' => "Cara Booking Kamar Kos:\n1. Cari kos yang diinginkan di halaman Pencarian atau Rekomendasi.\n2. Buka halaman detail kos, pilih kamar yang berstatus 'Tersedia', lalu klik 'Booking'.\n3. Tentukan tanggal check-in dan durasi sewa (bulan/tahun), lalu kirim pengajuan.\n4. Tunggu persetujuan pemilik, kemudian lakukan pembayaran tagihan.",
            'links' => [['label' => 'Cari Kos Sekarang', 'url' => BASE_URL . 'search.php']],
            'suggestions' => ['Rekomendasi Kos', 'Status Booking', 'Cara Pembayaran']
        ];
    } else {
        $st = $pdo->prepare("SELECT b.id, b.code, b.checkin_date, b.duration, b.duration_type, b.total_price, b.status, k.name kos_name, r.name room_name
            FROM bookings b
            JOIN kos k ON k.id = b.kos_id
            JOIN rooms r ON r.id = b.room_id
            WHERE b.tenant_id = ?
            ORDER BY b.created_at DESC LIMIT 5");
        $st->execute([$userId]);
        $bks = $st->fetchAll();

        if (!$bks) {
            $response = [
                'reply' => "Anda belum memiliki riwayat booking saat ini. Yuk cari kos yang cocok dan ajukan booking!",
                'links' => [['label' => 'Cari Kos', 'url' => BASE_URL . 'search.php']],
                'suggestions' => ['Rekomendasi Kos', 'Kos Murah', 'Cara Booking']
            ];
        } else {
            $stMap = ['pending' => 'Menunggu Persetujuan', 'approved' => 'Disetujui (Silakan Bayar)', 'active' => 'Aktif', 'rejected' => 'Ditolak', 'finished' => 'Selesai', 'cancelled' => 'Dibatalkan'];
            $lines = ["Berikut daftar booking terbaru Anda:"];
            $links = [];
            foreach ($bks as $b) {
                $lbl = $stMap[$b['status']] ?? $b['status'];
                $lines[] = "• {$b['code']} — {$b['kos_name']} ({$b['room_name']}), Check-in " . tanggal($b['checkin_date']) . " [{$lbl}]";
                $links[] = ['label' => 'Detail ' . $b['code'], 'url' => BASE_URL . 'tenant/booking_detail.php?id=' . (int)$b['id']];
            }
            $response = [
                'reply' => implode("\n", $lines),
                'links' => $links,
                'suggestions' => ['Cek Tagihan Saya', 'Cara Pembayaran', 'Rekomendasi Kos']
            ];
        }
    }
}

// 4. Favorit / Ulasan / Chat Pemilik / Bantuan
elseif (preg_match('/(favorit|simpan|wishlist)/i', $lower)) {
    $st = $pdo->prepare("SELECT k.id, k.name, k.city FROM favorites f JOIN kos k ON k.id = f.kos_id WHERE f.user_id = ? ORDER BY f.created_at DESC LIMIT 5");
    $st->execute([$userId]);
    $favs = $st->fetchAll();
    if (!$favs) {
        $reply = "Anda belum menyimpan kos favorit. Klik ikon hati pada kartu kos untuk menyimpannya.";
        $links = [['label' => 'Cari Kos', 'url' => BASE_URL . 'search.php']];
    } else {
        $lines = ["Daftar kos favorit Anda:"];
        $links = [];
        foreach ($favs as $f) {
            $lines[] = "• {$f['name']} ({$f['city']})";
            $links[] = ['label' => $f['name'], 'url' => BASE_URL . 'detail.php?id=' . (int)$f['id']];
        }
        $reply = implode("\n", $lines);
    }
    $response = ['reply' => $reply, 'links' => $links, 'suggestions' => ['Rekomendasi Kos', 'Status Booking', 'Cek Tagihan Saya']];
}
elseif (preg_match('/(chat\s+pemilik|hubungi\s+pemilik|tanya\s+pemilik|kontak\s+pemilik)/i', $lower)) {
    $response = [
        'reply' => "Anda bisa langsung mengirim pesan ke pemilik kos melalui menu Chat di sidebar kiri, atau klik tombol 'Chat Pemilik' di halaman detail kos.",
        'links' => [['label' => 'Buka Menu Chat', 'url' => BASE_URL . 'tenant/chat.php']],
        'suggestions' => ['Rekomendasi Kos', 'Status Booking', 'Cek Tagihan Saya']
    ];
}
elseif (preg_match('/(ulasan|review|rating\s+saya|komentar)/i', $lower)) {
    $response = [
        'reply' => "Anda dapat memberikan ulasan & rating untuk kos yang pernah/sedang Anda tempati melalui menu Ulasan Saya.",
        'links' => [['label' => 'Buka Ulasan Saya', 'url' => BASE_URL . 'tenant/reviews.php']],
        'suggestions' => ['Rekomendasi Kos', 'Status Booking', 'Cek Tagihan Saya']
    ];
}

// 5. Fasilitas & Rekomendasi Kos (cek database real)
if ($response === null) {
    $allFacilities = $pdo->query("SELECT id, name FROM facilities ORDER BY name")->fetchAll();
    $matchedFacilities = [];
    foreach ($allFacilities as $fac) {
        $fLower = mb_strtolower($fac['name'], 'UTF-8');
        if (mb_strpos($lower, $fLower) !== false) {
            $matchedFacilities[] = $fac;
        }
    }
    // Sinonim umum fasilitas
    $synonyms = [
        'km dalam' => 'kamar mandi dalam',
        'kamar mandi' => 'kamar mandi dalam',
        'internet' => 'wifi',
        'wi-fi' => 'wifi',
        'parkiran' => 'parkir',
        'dapur' => 'dapur',
        'laundry' => 'laundry',
        'kulkas' => 'kulkas',
        'kasur' => 'kasur',
        'lemari' => 'lemari',
        'meja' => 'meja',
    ];
    foreach ($synonyms as $syn => $target) {
        if (mb_strpos($lower, $syn) !== false) {
            foreach ($allFacilities as $fac) {
                if (mb_strpos(mb_strtolower($fac['name'], 'UTF-8'), $target) !== false) {
                    $exists = false;
                    foreach ($matchedFacilities as $mf) {
                        if ($mf['id'] === $fac['id']) { $exists = true; break; }
                    }
                    if (!$exists) $matchedFacilities[] = $fac;
                }
            }
        }
    }

    // Cek apakah user menyebut nama kos tertentu
    $allKos = $pdo->query("SELECT id, name, city, type, address, description, rules FROM kos WHERE status = 'approved'")->fetchAll();
    $matchedKos = null;
    foreach ($allKos as $k) {
        $kName = mb_strtolower($k['name'], 'UTF-8');
        if (mb_strpos($lower, $kName) !== false) {
            $matchedKos = $k;
            break;
        }
    }

    // Jika menyebut nama kos spesifik (mis. tanya fasilitas / info kos tersebut)
    if ($matchedKos) {
        $stF = $pdo->prepare("SELECT f.name FROM kos_facilities kf JOIN facilities f ON f.id = kf.facility_id WHERE kf.kos_id = ? ORDER BY f.name");
        $stF->execute([(int)$matchedKos['id']]);
        $fNames = $stF->fetchAll(PDO::FETCH_COLUMN);

        $stR = $pdo->prepare("SELECT name, price, status FROM rooms WHERE kos_id = ? ORDER BY price ASC");
        $stR->execute([(int)$matchedKos['id']]);
        $rooms = $stR->fetchAll();

        $availRooms = array_filter($rooms, fn($r) => $r['status'] === 'available');
        $minPrice = $rooms ? rupiah($rooms[0]['price']) . '/bln' : '-';

        $lines = [
            "Informasi {$matchedKos['name']} (" . ucfirst($matchedKos['type']) . ", {$matchedKos['city']}):",
            "• Alamat: {$matchedKos['address']}",
            "• Harga mulai: {$minPrice} (" . count($availRooms) . " dari " . count($rooms) . " kamar tersedia)",
            "• Fasilitas: " . ($fNames ? implode(', ', $fNames) : 'Belum dicantumkan'),
        ];
        if (!empty($matchedKos['rules'])) {
            $lines[] = "• Peraturan: " . $matchedKos['rules'];
        }
        $response = [
            'reply' => implode("\n", $lines),
            'links' => [['label' => 'Buka Detail ' . $matchedKos['name'], 'url' => BASE_URL . 'detail.php?id=' . (int)$matchedKos['id']]],
            'suggestions' => ['Cara Booking', 'Rekomendasi Kos', 'Cek Tagihan Saya']
        ];
    }
    // Jika bertanya daftar fasilitas secara umum tanpa filter lain
    elseif (preg_match('/(fasilitas|fitur)/i', $lower) && !$matchedFacilities && !preg_match('/(rekomendasi|cari|murah|putra|putri|campur|budget|harga)/i', $lower)) {
        $facList = array_map(fn($f) => $f['name'], $allFacilities);
        $reply = "Fasilitas yang tersedia di kos-kos KosEka antara lain:\n• "
               . ($facList ? implode("\n• ", $facList) : 'WiFi, AC, Kamar Mandi Dalam, Parkir, dll.')
               . "\n\nAnda bisa mengetik misalnya: \"Kos dengan AC dan WiFi\" atau \"Fasilitas [Nama Kos]\" untuk info lebih spesifik.";
        $response = [
            'reply' => $reply,
            'links' => [['label' => 'Filter Fasilitas di Pencarian', 'url' => BASE_URL . 'search.php']],
            'suggestions' => ['Rekomendasi Kos', 'Kos Murah', 'Cek Tagihan Saya']
        ];
    }
    // Rekomendasi / Pencarian Kos berdasarkan tipe, kota, budget, fasilitas, murah/terbaik
    elseif (
        $matchedFacilities ||
        preg_match('/(rekomendasi|recomendasi|saran|cari|kos|kost|murah|termurah|terbaik|rating|putra|putri|campur|budget|harga|kamar|tersedia)/i', $lower)
    ) {
        $where = ["k.status = 'approved'"];
        $params = [];
        $descParts = [];

        // Filter tipe
        if (preg_match('/\bputra\b|\bcowok\b|\bpria\b/i', $lower)) {
            $where[] = "k.type = 'putra'";
            $descParts[] = 'Putra';
        } elseif (preg_match('/\bputri\b|\bcewek\b|\bwanita\b/i', $lower)) {
            $where[] = "k.type = 'putri'";
            $descParts[] = 'Putri';
        } elseif (preg_match('/\bcampur\b/i', $lower)) {
            $where[] = "k.type = 'campur'";
            $descParts[] = 'Campur';
        }

        // Filter kota (otomatis cocokkan dengan kota yang ada di DB)
        $cities = $pdo->query("SELECT DISTINCT city FROM kos WHERE status = 'approved'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($cities as $c) {
            if ($c && mb_strpos($lower, mb_strtolower($c, 'UTF-8')) !== false) {
                $where[] = "k.city = ?";
                $params[] = $c;
                $descParts[] = "Kota {$c}";
                break;
            }
        }

        // Filter fasilitas
        foreach ($matchedFacilities as $mf) {
            $where[] = "EXISTS (SELECT 1 FROM kos_facilities kf WHERE kf.kos_id = k.id AND kf.facility_id = ?)";
            $params[] = (int)$mf['id'];
            $descParts[] = $mf['name'];
        }

        // Filter budget
        $budget = cb_parse_budget($lower);
        $having = [];
        if ($budget !== null) {
            $having[] = "min_price <= " . (int)$budget;
            $descParts[] = "maks " . rupiah($budget);
        }

        $orderBy = "avg_rating DESC, avail_rooms DESC, min_price ASC";
        if (preg_match('/(murah|termurah|hemat|terjangkau)/i', $lower)) {
            $orderBy = "min_price ASC, avg_rating DESC";
            $descParts[] = 'harga termurah';
        }

        $sql = "SELECT k.id, k.name, k.type, k.city,
                (SELECT MIN(r.price) FROM rooms r WHERE r.kos_id = k.id AND r.status = 'available') AS min_price,
                (SELECT COUNT(*) FROM rooms r WHERE r.kos_id = k.id AND r.status = 'available') AS avail_rooms,
                (SELECT AVG(rv.rating) FROM reviews rv WHERE rv.kos_id = k.id AND rv.status = 'published') AS avg_rating
                FROM kos k
                WHERE " . implode(' AND ', $where) . "
                HAVING avail_rooms > 0" . ($having ? ' AND ' . implode(' AND ', $having) : '') . "
                ORDER BY {$orderBy}
                LIMIT 4";

        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();

        $intro = $descParts
            ? "Rekomendasi kos (" . implode(', ', $descParts) . "):"
            : "Berikut rekomendasi kos terbaik yang masih memiliki kamar tersedia:";

        $response = cb_format_kos_results($rows, $intro);
    }
}

// 6. Fallback jika tidak dikenali
if ($response === null) {
    $response = [
        'reply' => "Maaf, saya belum sepenuhnya memahami pertanyaan tersebut.\nAnda bisa menanyakan hal seperti:\n• \"Rekomendasi kos putri di bawah 1 juta\"\n• \"Kos yang ada AC dan WiFi\"\n• \"Cek tagihan saya\" atau \"Cara pembayaran\"\n• \"Status booking saya\"",
        'links' => [['label' => 'Pusat Bantuan', 'url' => BASE_URL . 'help.php']],
        'suggestions' => ['Rekomendasi Kos', 'Cek Tagihan Saya', 'Tanya Fasilitas', 'Status Booking', 'Cara Pembayaran']
    ];
}

echo json_encode(['ok' => true] + $response, JSON_UNESCAPED_UNICODE);
