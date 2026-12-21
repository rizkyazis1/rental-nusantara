<?php
header('Content-Type: application/json');
require_once '../config/koneksi.php';

function ensureSchemaUpgrades(PDO $pdo): void {
    $col = $pdo->query("SHOW COLUMNS FROM cars LIKE 'deskripsi'")->fetch();
    if (!$col) {
        $pdo->exec("ALTER TABLE cars ADD COLUMN deskripsi TEXT DEFAULT NULL AFTER kapasitas");
        $defaults = [
            'CAR-01' => 'MPV keluarga irit BBM dengan kabin luas, AC double blower, cocok untuk perjalanan dalam dan luar kota.',
            'CAR-02' => 'City car lincah dan hemat bahan bakar, sangat nyaman untuk mobilitas harian di perkotaan.',
            'CAR-03' => 'SUV tangguh berpenampilan gagah dengan interior mewah, ideal untuk perjalanan bisnis maupun medan menantang.',
            'CAR-04' => 'MPV eksekutif dengan suspensi empuk, kabin senyap, dan ruang kaki lega untuk kenyamanan maksimal.',
            'CAR-05' => 'SUV sporty bertenaga besar dengan fitur keselamatan lengkap, siap menemani perjalanan jarak jauh.',
            'CAR-06' => 'Mobil keluarga ekonomis 7 penumpang dengan bagasi praktis dan konsumsi BBM super irit.',
            'CAR-07' => 'MPV terjangkau dengan kapasitas 7 kursi, nyaman untuk kebutuhan keluarga dan perjalanan harian.',
        ];
        $upd = $pdo->prepare("UPDATE cars SET deskripsi = ? WHERE id = ? AND deskripsi IS NULL");
        foreach ($defaults as $id => $desc) {
            $upd->execute([$desc, $id]);
        }
    }

    $userCols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('no_ktp', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN no_ktp VARCHAR(30) DEFAULT NULL AFTER no_hp");
    }
    if (!in_array('no_sim', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN no_sim VARCHAR(30) DEFAULT NULL AFTER no_ktp");
    }
    if (!in_array('alamat', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN alamat TEXT DEFAULT NULL AFTER no_sim");
    }
    if (!in_array('foto_ktp', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN foto_ktp TEXT DEFAULT NULL AFTER alamat");
    }
    if (!in_array('foto_sim', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN foto_sim TEXT DEFAULT NULL AFTER foto_ktp");
    }
    if (!in_array('promo_used', $userCols, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN promo_used TINYINT(1) DEFAULT 0 AFTER promo_claimed");
    }

    $rentalColsMeta = $pdo->query("SHOW COLUMNS FROM rentals")->fetchAll(PDO::FETCH_ASSOC);
    $rentalCols = array_column($rentalColsMeta, 'Field');
    $rentalTypeMap = [];
    foreach ($rentalColsMeta as $meta) {
        $rentalTypeMap[$meta['Field']] = $meta['Type'];
    }

    if (isset($rentalTypeMap['metode_bayar']) && strpos($rentalTypeMap['metode_bayar'], 'Transfer') === false) {
        $pdo->exec("ALTER TABLE rentals MODIFY COLUMN metode_bayar ENUM('Cash','QRIS','Transfer') NOT NULL");
    }
    if (!in_array('promo_applied', $rentalCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN promo_applied TINYINT(1) DEFAULT 0 AFTER metode_bayar");
    }
    if (!in_array('perjanjian_disetujui', $rentalCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN perjanjian_disetujui TINYINT(1) DEFAULT 0 AFTER promo_applied");
    }
    if (!in_array('waktu_perjanjian', $rentalCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN waktu_perjanjian DATETIME DEFAULT NULL AFTER perjanjian_disetujui");
    }
    if (!in_array('bukti_pembayaran', $rentalCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN bukti_pembayaran TEXT DEFAULT NULL AFTER waktu_perjanjian");
    }
    if (!in_array('alasan_penolakan', $rentalCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN alasan_penolakan TEXT DEFAULT NULL AFTER bukti_pembayaran");
    }
    if (!in_array('waktu_persetujuan', $rentalCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN waktu_persetujuan DATETIME DEFAULT NULL AFTER alasan_penolakan");
    }
    if (!in_array('batas_kembali', $rentalCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN batas_kembali DATETIME DEFAULT NULL AFTER waktu_keluar");
    }
    if (!in_array('waktu_user_kembali', $rentalCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN waktu_user_kembali DATETIME DEFAULT NULL AFTER batas_kembali");
    }
    if (!in_array('terlambat_hari', $rentalCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN terlambat_hari INT(11) DEFAULT 0 AFTER waktu_masuk");
    }
    if (!in_array('denda_persen', $rentalCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN denda_persen DECIMAL(5,2) DEFAULT 0.00 AFTER terlambat_hari");
    }
    if (!in_array('denda_nominal', $rentalCols, true)) {
        $pdo->exec("ALTER TABLE rentals ADD COLUMN denda_nominal INT(11) DEFAULT 0 AFTER denda_persen");
    }
    if (isset($rentalTypeMap['status']) && strpos($rentalTypeMap['status'], 'awaiting_payment') === false) {
        $pdo->exec("ALTER TABLE rentals MODIFY COLUMN status ENUM('awaiting_payment','waiting_approval','rejected_payment','active','return_requested','completed','cancelled') DEFAULT 'waiting_approval'");
    }

    $pdo->exec("UPDATE rentals SET batas_kembali = DATE_ADD(waktu_keluar, INTERVAL durasi_hari DAY) WHERE batas_kembali IS NULL AND waktu_keluar IS NOT NULL AND status IN ('active','return_requested','completed')");

    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (setting_key VARCHAR(50) PRIMARY KEY, setting_value VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('late_fee_percent', '10')");
}

function getLateFeePercent(PDO $pdo): float {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'late_fee_percent'");
    $stmt->execute();
    $val = $stmt->fetchColumn();
    return $val !== false ? max(0.0, (float)$val) : 10.0;
}

ensureSchemaUpgrades($pdo);

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

switch ($action) {
    // 1. REGISTRASI USER WAJIB
    case 'register':
        $nama = trim($input['nama'] ?? '');
        $email = strtolower(trim($input['email'] ?? ''));
        $no_hp = trim($input['no_hp'] ?? '');
        $pass = $input['password'] ?? '';

        if (!$nama || !$email || !$no_hp || !$pass) {
            echo json_encode(['status' => 'error', 'message' => 'Semua kolom wajib diisi!']);
            exit;
        }

        $cek = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $cek->execute([$email]);
        if ($cek->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Email sudah terdaftar!']);
            exit;
        }

        $member_id = 'ND-2026-' . rand(1000, 9999);
        $hashed = password_hash($pass, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("INSERT INTO users (nama, email, no_hp, password, role, member_id) VALUES (?, ?, ?, ?, 'user', ?)");
        $stmt->execute([$nama, $email, $no_hp, $hashed, $member_id]);

        $userId = $pdo->lastInsertId();
        $_SESSION['user'] = [
            'id' => $userId,
            'nama' => $nama,
            'email' => $email,
            'role' => 'user',
            'member_id' => $member_id,
            'promo_claimed' => 0,
            'promo_used' => 0
        ];

        echo json_encode(['status' => 'success', 'message' => "Registrasi berhasil! Kartu Member $member_id aktif.", 'user' => $_SESSION['user']]);
        break;

    // 2. LOGIN USER / ADMIN
    case 'login':
        $email = strtolower(trim($input['email'] ?? ''));
        $pass = $input['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($pass, $user['password'])) {
            echo json_encode(['status' => 'error', 'message' => 'Email atau kata sandi salah!']);
            exit;
        }

        unset($user['password']);
        $_SESSION['user'] = $user;
        echo json_encode(['status' => 'success', 'user' => $user]);
        break;

    // 3. LOGOUT
    case 'logout':
        session_destroy();
        echo json_encode(['status' => 'success']);
        break;

    // 4. UBAH PASSWORD MANDIRI (ADMIN & USER)
    case 'change_password':
        if (!isset($_SESSION['user'])) {
            echo json_encode(['status' => 'error', 'message' => 'Sesi tidak valid.']);
            exit;
        }
        $oldPass = $input['old_password'] ?? '';
        $newPass = $input['new_password'] ?? '';

        if (strlen($newPass) < 6) {
            echo json_encode(['status' => 'error', 'message' => 'Password baru minimal 6 karakter!']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user']['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($oldPass, $row['password'])) {
            echo json_encode(['status' => 'error', 'message' => 'Password lama tidak sesuai!']);
            exit;
        }

        $newHashed = password_hash($newPass, PASSWORD_BCRYPT);
        $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $upd->execute([$newHashed, $_SESSION['user']['id']]);

        echo json_encode(['status' => 'success', 'message' => 'Password Anda berhasil diperbarui!']);
        break;

    // 5. AMBIL DATA DASHBOARD
    case 'get_state':
        if (!isset($_SESSION['user'])) {
            echo json_encode(['status' => 'unauthenticated']);
            exit;
        }

        $uStmt = $pdo->prepare("SELECT id, nama, email, no_hp, no_ktp, no_sim, alamat, foto_ktp, foto_sim, role, member_id, promo_claimed, promo_used FROM users WHERE id = ?");
        $uStmt->execute([$_SESSION['user']['id']]);
        $_SESSION['user'] = $uStmt->fetch();

        $cars = $pdo->query("SELECT * FROM cars ORDER BY id ASC")->fetchAll();
        $lateFeePercent = getLateFeePercent($pdo);

        if ($_SESSION['user']['role'] === 'admin') {
            $rentals = $pdo->query("
                SELECT r.*, u.nama AS user_name, u.member_id, u.no_hp, u.no_ktp, u.no_sim, u.alamat, u.foto_ktp, u.foto_sim, c.nama_mobil, c.kategori, c.transmisi, c.kapasitas, c.harga_per_hari
                FROM rentals r 
                JOIN users u ON r.user_id = u.id 
                JOIN cars c ON r.car_id = c.id 
                ORDER BY COALESCE(r.waktu_keluar, r.waktu_perjanjian) DESC, r.id DESC
            ")->fetchAll();
        } else {
            $rStmt = $pdo->prepare("
                SELECT r.*, c.nama_mobil, c.kategori, c.transmisi, c.kapasitas, c.harga_per_hari
                FROM rentals r 
                JOIN cars c ON r.car_id = c.id 
                WHERE r.user_id = ? 
                ORDER BY COALESCE(r.waktu_keluar, r.waktu_perjanjian) DESC, r.id DESC
            ");
            $rStmt->execute([$_SESSION['user']['id']]);
            $rentals = $rStmt->fetchAll();
        }

        echo json_encode([
            'status' => 'authenticated',
            'user' => $_SESSION['user'],
            'cars' => $cars,
            'rentals' => $rentals,
            'settings' => [
                'late_fee_percent' => $lateFeePercent
            ]
        ]);
        break;

    // 6. KLAIM PROMO KARTU MEMBER (15%, SEKALI PAKAI)
    case 'claim_promo':
        if (!isset($_SESSION['user'])) exit;
        $uCheck = $pdo->prepare("SELECT promo_claimed, promo_used FROM users WHERE id = ?");
        $uCheck->execute([$_SESSION['user']['id']]);
        $uRow = $uCheck->fetch();
        if ($uRow && (int)$uRow['promo_used'] === 1) {
            echo json_encode(['status' => 'error', 'message' => 'Voucher promo pengguna baru hanya berlaku 1 kali dan sudah terpakai!']);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE users SET promo_claimed = 1 WHERE id = ?");
        $stmt->execute([$_SESSION['user']['id']]);
        $_SESSION['user']['promo_claimed'] = 1;
        echo json_encode(['status' => 'success', 'message' => 'Promo Diskon 15% (1x pakai) berhasil diklaim!']);
        break;

    // 6B. SIMPAN DATA PELENGKAPAN KTP, SIM & ALAMAT USER
    case 'save_documents':
        if (!isset($_SESSION['user'])) {
            echo json_encode(['status' => 'error', 'message' => 'Sesi tidak valid.']);
            exit;
        }

        $noKtp = preg_replace('/\s+/', '', trim($_POST['no_ktp'] ?? ''));
        $noSim = trim($_POST['no_sim'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');

        if (!preg_match('/^\d{16}$/', $noKtp)) {
            echo json_encode(['status' => 'error', 'message' => 'Nomor KTP (NIK) wajib 16 digit angka!']);
            exit;
        }
        if (strlen($noSim) < 6) {
            echo json_encode(['status' => 'error', 'message' => 'Nomor SIM wajib diisi dengan benar (minimal 6 karakter)!']);
            exit;
        }
        if (!$alamat) {
            echo json_encode(['status' => 'error', 'message' => 'Alamat lengkap sesuai KTP wajib diisi!']);
            exit;
        }

        $uStmt = $pdo->prepare("SELECT foto_ktp, foto_sim FROM users WHERE id = ?");
        $uStmt->execute([$_SESSION['user']['id']]);
        $existingUser = $uStmt->fetch();

        $fotoKtpPath = $existingUser['foto_ktp'] ?? '';
        $fotoSimPath = $existingUser['foto_sim'] ?? '';

        $uploadDir = '../assets/img/docs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (isset($_FILES['foto_ktp']) && $_FILES['foto_ktp']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto_ktp']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                echo json_encode(['status' => 'error', 'message' => 'Format foto KTP harus JPG, PNG, atau WEBP!']);
                exit;
            }
            $fileName = 'ktp_' . $_SESSION['user']['id'] . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['foto_ktp']['tmp_name'], $uploadDir . $fileName)) {
                if ($fotoKtpPath && strpos($fotoKtpPath, 'assets/img/docs/') === 0 && file_exists('../' . $fotoKtpPath)) {
                    unlink('../' . $fotoKtpPath);
                }
                $fotoKtpPath = 'assets/img/docs/' . $fileName;
            }
        }

        if (isset($_FILES['foto_sim']) && $_FILES['foto_sim']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto_sim']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                echo json_encode(['status' => 'error', 'message' => 'Format foto SIM harus JPG, PNG, atau WEBP!']);
                exit;
            }
            $fileName = 'sim_' . $_SESSION['user']['id'] . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['foto_sim']['tmp_name'], $uploadDir . $fileName)) {
                if ($fotoSimPath && strpos($fotoSimPath, 'assets/img/docs/') === 0 && file_exists('../' . $fotoSimPath)) {
                    unlink('../' . $fotoSimPath);
                }
                $fotoSimPath = 'assets/img/docs/' . $fileName;
            }
        }

        if (!$fotoKtpPath || !$fotoSimPath) {
            echo json_encode(['status' => 'error', 'message' => 'Foto KTP dan Foto SIM wajib diunggah!']);
            exit;
        }

        $upd = $pdo->prepare("UPDATE users SET no_ktp = ?, no_sim = ?, alamat = ?, foto_ktp = ?, foto_sim = ? WHERE id = ?");
        $upd->execute([$noKtp, $noSim, $alamat, $fotoKtpPath, $fotoSimPath, $_SESSION['user']['id']]);

        $_SESSION['user']['no_ktp'] = $noKtp;
        $_SESSION['user']['no_sim'] = $noSim;
        $_SESSION['user']['alamat'] = $alamat;
        $_SESSION['user']['foto_ktp'] = $fotoKtpPath;
        $_SESSION['user']['foto_sim'] = $fotoSimPath;

        echo json_encode(['status' => 'success', 'message' => 'Data KTP, SIM & Alamat berhasil disimpan! Anda sekarang dapat memesan mobil.', 'user' => $_SESSION['user']]);
        break;

    // 7. PROSES SEWA MOBIL & SURAT PERJANJIAN
    case 'rent_car':
        if (!isset($_SESSION['user'])) exit;
        $carId = $input['car_id'] ?? '';
        $days = max(1, (int)($input['days'] ?? 1));
        $usePromo = (bool)($input['use_promo'] ?? false);
        $payment = $input['payment_method'] ?? 'Cash';
        $agreementAccepted = !empty($input['agreement_accepted']);

        if (!in_array($payment, ['Cash', 'QRIS', 'Transfer'], true)) {
            echo json_encode(['status' => 'error', 'message' => 'Metode pembayaran tidak valid!']);
            exit;
        }

        $uCheck = $pdo->prepare("SELECT promo_claimed, promo_used, no_ktp, no_sim, alamat, foto_ktp, foto_sim FROM users WHERE id = ?");
        $uCheck->execute([$_SESSION['user']['id']]);
        $userRow = $uCheck->fetch();

        if (!$userRow || !$userRow['no_ktp'] || !$userRow['no_sim'] || !$userRow['alamat'] || !$userRow['foto_ktp'] || !$userRow['foto_sim']) {
            echo json_encode(['status' => 'error', 'message' => 'Harap lengkapi data KTP, SIM, dan alamat terlebih dahulu sebelum memesan rental mobil!']);
            exit;
        }

        if (!$agreementAccepted) {
            echo json_encode(['status' => 'error', 'message' => 'Anda wajib menyetujui Surat Perjanjian Peminjaman Kendaraan sebelum memesan!']);
            exit;
        }

        if ($usePromo && ((int)$userRow['promo_claimed'] !== 1 || (int)$userRow['promo_used'] === 1)) {
            echo json_encode(['status' => 'error', 'message' => 'Voucher promo pengguna baru tidak tersedia atau sudah pernah digunakan!']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $cStmt = $pdo->prepare("SELECT * FROM cars WHERE id = ? FOR UPDATE");
            $cStmt->execute([$carId]);
            $car = $cStmt->fetch();

            if (!$car || $car['status'] !== 'ready') {
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Mobil sedang tidak ready / baru saja disewa!']);
                exit;
            }

            $promoApplied = ($usePromo && (int)$userRow['promo_claimed'] === 1 && (int)$userRow['promo_used'] === 0) ? 1 : 0;
            $subtotal = $car['harga_per_hari'] * $days;
            $total = $promoApplied === 1 ? round($subtotal * 0.85) : $subtotal;
            $trxId = 'TRX-' . rand(100000, 999999);
            $requiresProof = ($payment === 'QRIS' || $payment === 'Transfer');
            $initialStatus = $requiresProof ? 'awaiting_payment' : 'waiting_approval';

            $ins = $pdo->prepare("INSERT INTO rentals (id, user_id, car_id, durasi_hari, total_harga, metode_bayar, promo_applied, perjanjian_disetujui, waktu_perjanjian, status) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW(), ?)");
            $ins->execute([$trxId, $_SESSION['user']['id'], $carId, $days, $total, $payment, $promoApplied, $initialStatus]);

            if ($promoApplied === 1) {
                $pdo->prepare("UPDATE users SET promo_used = 1 WHERE id = ?")->execute([$_SESSION['user']['id']]);
                $_SESSION['user']['promo_used'] = 1;
            }

            $upd = $pdo->prepare("UPDATE cars SET status = 'rented' WHERE id = ?");
            $upd->execute([$carId]);

            $pdo->commit();
            $msg = $requiresProof
                ? "Pesanan {$car['nama_mobil']} dibuat! Silakan unggah bukti pembayaran {$payment} agar Admin dapat memverifikasi pesanan Anda."
                : "Pesanan {$car['nama_mobil']} (Cash) dibuat! Menunggu konfirmasi Admin saat serah terima unit.";
            echo json_encode([
                'status' => 'success',
                'message' => $msg,
                'rental_id' => $trxId,
                'requires_payment_proof' => $requiresProof,
                'rental_status' => $initialStatus
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Terjadi kesalahan transaksi.']);
        }
        break;

    // 7B. USER: UPLOAD BUKTI PEMBAYARAN QRIS / TRANSFER
    case 'upload_payment_proof':
        if (!isset($_SESSION['user'])) {
            echo json_encode(['status' => 'error', 'message' => 'Sesi tidak valid.']);
            exit;
        }
        $rentalId = trim($_POST['rental_id'] ?? '');
        $rStmt = $pdo->prepare("SELECT * FROM rentals WHERE id = ? AND user_id = ?");
        $rStmt->execute([$rentalId, $_SESSION['user']['id']]);
        $rental = $rStmt->fetch();

        if (!$rental) {
            echo json_encode(['status' => 'error', 'message' => 'Data pesanan tidak ditemukan!']);
            exit;
        }
        if (!in_array($rental['status'], ['awaiting_payment', 'rejected_payment'], true)) {
            echo json_encode(['status' => 'error', 'message' => 'Pesanan ini tidak memerlukan upload bukti pembayaran saat ini.']);
            exit;
        }
        if (!isset($_FILES['bukti_pembayaran']) || $_FILES['bukti_pembayaran']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['status' => 'error', 'message' => 'Harap pilih file foto bukti pembayaran terlebih dahulu!']);
            exit;
        }

        $ext = strtolower(pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowed, true)) {
            echo json_encode(['status' => 'error', 'message' => 'Format bukti pembayaran harus JPG, PNG, atau WEBP!']);
            exit;
        }

        $uploadDir = '../assets/img/payments/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = 'pay_' . $rentalId . '_' . time() . '.' . $ext;
        if (!move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], $uploadDir . $fileName)) {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan file bukti pembayaran.']);
            exit;
        }

        if (!empty($rental['bukti_pembayaran']) && strpos($rental['bukti_pembayaran'], 'assets/img/payments/') === 0 && file_exists('../' . $rental['bukti_pembayaran'])) {
            unlink('../' . $rental['bukti_pembayaran']);
        }

        $proofPath = 'assets/img/payments/' . $fileName;
        $upd = $pdo->prepare("UPDATE rentals SET bukti_pembayaran = ?, status = 'waiting_approval', alasan_penolakan = NULL WHERE id = ?");
        $upd->execute([$proofPath, $rentalId]);

        echo json_encode(['status' => 'success', 'message' => 'Bukti pembayaran berhasil diunggah! Menunggu verifikasi dan persetujuan Admin.']);
        break;

    // 7C. ADMIN: ACC ATAU TOLAK BUKTI PEMBAYARAN / PESANAN
    case 'admin_verify_payment':
        if (($_SESSION['user']['role'] ?? '') !== 'admin') {
            echo json_encode(['status' => 'error', 'message' => 'Akses ditolak.']);
            exit;
        }
        $rentalId = trim($input['rental_id'] ?? '');
        $decision = trim($input['decision'] ?? '');
        $reason = trim($input['reason'] ?? '');

        $rStmt = $pdo->prepare("SELECT r.*, c.nama_mobil FROM rentals r JOIN cars c ON r.car_id = c.id WHERE r.id = ?");
        $rStmt->execute([$rentalId]);
        $rental = $rStmt->fetch();

        if (!$rental) {
            echo json_encode(['status' => 'error', 'message' => 'Data transaksi tidak ditemukan!']);
            exit;
        }
        if ($rental['status'] !== 'waiting_approval') {
            echo json_encode(['status' => 'error', 'message' => 'Pesanan ini tidak sedang menunggu persetujuan.']);
            exit;
        }

        if ($decision === 'approve') {
            if ($rental['metode_bayar'] !== 'Cash' && empty($rental['bukti_pembayaran'])) {
                echo json_encode(['status' => 'error', 'message' => 'Bukti pembayaran belum diunggah oleh penyewa.']);
                exit;
            }
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE rentals SET status = 'active', alasan_penolakan = NULL, waktu_persetujuan = NOW(), waktu_keluar = NOW(), batas_kembali = DATE_ADD(NOW(), INTERVAL durasi_hari DAY) WHERE id = ?")->execute([$rentalId]);
            $pdo->prepare("UPDATE cars SET status = 'rented' WHERE id = ?")->execute([$rental['car_id']]);
            $pdo->commit();

            echo json_encode(['status' => 'success', 'message' => "Rental {$rental['nama_mobil']} ($rentalId) telah DI-ACC! User mendapat konfirmasi bahwa unit siap/aktif disewa."]);
        } elseif ($decision === 'reject') {
            if ($reason === '') {
                echo json_encode(['status' => 'error', 'message' => 'Wajib mengisi alasan penolakan agar user mengetahui perbaikannya!']);
                exit;
            }
            $pdo->prepare("UPDATE rentals SET status = 'rejected_payment', alasan_penolakan = ? WHERE id = ?")->execute([$reason, $rentalId]);
            echo json_encode(['status' => 'success', 'message' => "Pesanan $rentalId ditolak. User telah diberi tahu alasan penolakan untuk mengunggah ulang bukti pembayaran."]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Keputusan tidak valid.']);
        }
        break;

    // 7D. USER: BATALKAN PESANAN (SEBELUM UNIT AKTIF KELUAR)
    case 'cancel_rental':
        if (!isset($_SESSION['user'])) exit;
        $rentalId = trim($input['rental_id'] ?? '');

        $pdo->beginTransaction();
        try {
            $rStmt = $pdo->prepare("SELECT * FROM rentals WHERE id = ? AND user_id = ? FOR UPDATE");
            $rStmt->execute([$rentalId, $_SESSION['user']['id']]);
            $rental = $rStmt->fetch();

            if (!$rental) {
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Pesanan tidak ditemukan!']);
                exit;
            }
            if (!in_array($rental['status'], ['awaiting_payment', 'waiting_approval', 'rejected_payment'], true)) {
                $pdo->rollBack();
                echo json_encode(['status' => 'error', 'message' => 'Pesanan yang sudah berjalan/selesai tidak dapat dibatalkan. Gunakan konfirmasi pengembalian unit.']);
                exit;
            }

            $pdo->prepare("UPDATE rentals SET status = 'cancelled' WHERE id = ?")->execute([$rentalId]);
            $pdo->prepare("UPDATE cars SET status = 'ready' WHERE id = ?")->execute([$rental['car_id']]);

            if ((int)$rental['promo_applied'] === 1) {
                $pdo->prepare("UPDATE users SET promo_used = 0 WHERE id = ?")->execute([$_SESSION['user']['id']]);
                $_SESSION['user']['promo_used'] = 0;
            }

            $pdo->commit();
            echo json_encode(['status' => 'success', 'message' => 'Pesanan berhasil dibatalkan dan unit kembali tersedia (READY).']);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Gagal membatalkan pesanan.']);
        }
        break;

    // 7E. USER: KONFIRMASI MOBIL SUDAH DIKEMBALIKAN
    case 'user_confirm_return':
        if (!isset($_SESSION['user'])) exit;
        $rentalId = trim($input['rental_id'] ?? '');

        $rStmt = $pdo->prepare("SELECT * FROM rentals WHERE id = ? AND user_id = ?");
        $rStmt->execute([$rentalId, $_SESSION['user']['id']]);
        $rental = $rStmt->fetch();

        if (!$rental) {
            echo json_encode(['status' => 'error', 'message' => 'Data penyewaan tidak ditemukan!']);
            exit;
        }
        if ($rental['status'] !== 'active') {
            echo json_encode(['status' => 'error', 'message' => 'Hanya penyewaan aktif yang dapat dikonfirmasi pengembaliannya.']);
            exit;
        }

        $pdo->prepare("UPDATE rentals SET status = 'return_requested', waktu_user_kembali = NOW() WHERE id = ?")->execute([$rentalId]);
        echo json_encode(['status' => 'success', 'message' => 'Konfirmasi pengembalian mobil dikirim! Admin akan mengecek kondisi unit & batas waktu sewa.']);
        break;

    // 7F. ADMIN: ATUR PERSENTASE DENDA KETERLAMBATAN
    case 'update_late_fee_setting':
        if (($_SESSION['user']['role'] ?? '') !== 'admin') {
            echo json_encode(['status' => 'error', 'message' => 'Akses ditolak.']);
            exit;
        }
        $percent = max(0.0, min(1000.0, (float)($input['late_fee_percent'] ?? 10)));
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('late_fee_percent', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([(string)$percent]);

        echo json_encode(['status' => 'success', 'message' => "Pengaturan denda keterlambatan berhasil diubah menjadi {$percent}% per hari keterlambatan."]);
        break;

    // 8. ADMIN: TAMBAH ARMADA MOBIL BARU + UPLOAD DARI FILE EXPLORER
    case 'add_car':
        if (($_SESSION['user']['role'] ?? '') !== 'admin') exit;
        $nama = trim($_POST['nama_mobil'] ?? '');
        $kategori = trim($_POST['kategori'] ?? 'MPV');
        $transmisi = trim($_POST['transmisi'] ?? 'Automatic');
        $kapasitas = trim($_POST['kapasitas'] ?? '7 Kursi');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $harga = max(50000, (int)($_POST['harga_per_hari'] ?? 300000));

        if (!$nama) {
            echo json_encode(['status' => 'error', 'message' => 'Nama mobil wajib diisi!']);
            exit;
        }

        $gambarPath = 'https://images.unsplash.com/photo-1494976388531-d1058494cdd8?auto=format&fit=crop&w=600&q=80';

        if (isset($_FILES['foto_mobil']) && $_FILES['foto_mobil']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto_mobil']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed)) {
                echo json_encode(['status' => 'error', 'message' => 'Format foto harus JPG, PNG, atau WEBP!']);
                exit;
            }

            $uploadDir = '../assets/img/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $fileName = 'car_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['foto_mobil']['tmp_name'], $uploadDir . $fileName)) {
                $gambarPath = 'assets/img/' . $fileName;
            }
        }

        $newId = 'CAR-' . rand(100, 999);
        $stmt = $pdo->prepare("INSERT INTO cars (id, nama_mobil, kategori, transmisi, kapasitas, deskripsi, harga_per_hari, status, gambar_url) VALUES (?, ?, ?, ?, ?, ?, ?, 'ready', ?)");
        $stmt->execute([$newId, $nama, $kategori, $transmisi, $kapasitas, $deskripsi, $harga, $gambarPath]);

        echo json_encode(['status' => 'success', 'message' => "Unit $nama beserta fotonya berhasil ditambahkan!"]);
        break;

    // 9. ADMIN: EDIT KETERANGAN, DESKRIPSI & GANTI FOTO MOBIL
    case 'edit_car':
        if (($_SESSION['user']['role'] ?? '') !== 'admin') exit;
        $carId = trim($_POST['car_id'] ?? '');
        $nama = trim($_POST['nama_mobil'] ?? '');
        $kategori = trim($_POST['kategori'] ?? 'MPV');
        $transmisi = trim($_POST['transmisi'] ?? 'Automatic');
        $kapasitas = trim($_POST['kapasitas'] ?? '7 Kursi');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $harga = max(50000, (int)($_POST['harga_per_hari'] ?? 300000));

        if (!$carId || !$nama) {
            echo json_encode(['status' => 'error', 'message' => 'ID dan Nama mobil wajib diisi!']);
            exit;
        }

        $cek = $pdo->prepare("SELECT gambar_url FROM cars WHERE id = ?");
        $cek->execute([$carId]);
        $oldCar = $cek->fetch();

        if (!$oldCar) {
            echo json_encode(['status' => 'error', 'message' => 'Data mobil tidak ditemukan!']);
            exit;
        }

        $gambarPath = $oldCar['gambar_url'];

        if (isset($_FILES['foto_mobil']) && $_FILES['foto_mobil']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto_mobil']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed)) {
                echo json_encode(['status' => 'error', 'message' => 'Format foto harus JPG, PNG, atau WEBP!']);
                exit;
            }

            $uploadDir = '../assets/img/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $fileName = 'car_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['foto_mobil']['tmp_name'], $uploadDir . $fileName)) {
                if (strpos($gambarPath, 'assets/img/') === 0 && file_exists('../' . $gambarPath)) {
                    unlink('../' . $gambarPath);
                }
                $gambarPath = 'assets/img/' . $fileName;
            }
        }

        $stmt = $pdo->prepare("UPDATE cars SET nama_mobil = ?, kategori = ?, transmisi = ?, kapasitas = ?, deskripsi = ?, harga_per_hari = ?, gambar_url = ? WHERE id = ?");
        $stmt->execute([$nama, $kategori, $transmisi, $kapasitas, $deskripsi, $harga, $gambarPath, $carId]);

        echo json_encode(['status' => 'success', 'message' => "Keterangan & foto unit $nama berhasil diperbarui!"]);
        break;

    // 10. ADMIN: HAPUS ARMADA MOBIL
    case 'delete_car':
        if (($_SESSION['user']['role'] ?? '') !== 'admin') exit;
        $carId = $input['car_id'] ?? '';

        $cek = $pdo->prepare("SELECT nama_mobil, status, gambar_url FROM cars WHERE id = ?");
        $cek->execute([$carId]);
        $car = $cek->fetch();

        if (!$car) {
            echo json_encode(['status' => 'error', 'message' => 'Unit tidak ditemukan.']);
            exit;
        }

        if ($car['status'] === 'rented') {
            echo json_encode(['status' => 'error', 'message' => "Gagal menghapus! Unit {$car['nama_mobil']} sedang dirental pelanggan."]);
            exit;
        }

        if (strpos($car['gambar_url'], 'assets/img/') === 0 && file_exists('../' . $car['gambar_url'])) {
            unlink('../' . $car['gambar_url']);
        }

        $del = $pdo->prepare("DELETE FROM cars WHERE id = ?");
        $del->execute([$carId]);

        echo json_encode(['status' => 'success', 'message' => "Unit {$car['nama_mobil']} berhasil dihapus dari armada."]);
        break;

    // 11. ADMIN: UBAH CEPAT HARGA SEWA HARIAN
    case 'update_price':
        if (($_SESSION['user']['role'] ?? '') !== 'admin') exit;
        $carId = $input['car_id'];
        $price = max(50000, (int)$input['price']);

        $stmt = $pdo->prepare("UPDATE cars SET harga_per_hari = ? WHERE id = ?");
        $stmt->execute([$price, $carId]);
        echo json_encode(['status' => 'success', 'message' => 'Harga sewa berhasil diperbarui!']);
        break;

    // 12. ADMIN: KONFIRMASI MOBIL MASUK GARASI & HITUNG DENDA KETERLAMBATAN
    case 'return_car':
        if (($_SESSION['user']['role'] ?? '') !== 'admin') exit;
        $rentalId = trim($input['rental_id'] ?? '');
        $defaultPercent = getLateFeePercent($pdo);
        $overridePercent = isset($input['late_fee_percent']) && $input['late_fee_percent'] !== ''
            ? max(0.0, min(1000.0, (float)$input['late_fee_percent']))
            : $defaultPercent;

        $pdo->beginTransaction();
        $rStmt = $pdo->prepare("SELECT * FROM rentals WHERE id = ? FOR UPDATE");
        $rStmt->execute([$rentalId]);
        $rental = $rStmt->fetch();

        if (!$rental || !in_array($rental['status'], ['active', 'return_requested'], true)) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Pesanan tidak valid untuk dikonfirmasi pengembaliannya.']);
            exit;
        }

        $actualReturnStr = $rental['waktu_user_kembali'] ?: date('Y-m-d H:i:s');
        $deadlineStr = $rental['batas_kembali'];
        $lateDays = 0;
        $dendaPersen = 0.0;
        $dendaNominal = 0;

        if (!empty($deadlineStr) && strtotime($actualReturnStr) > strtotime($deadlineStr)) {
            $diffSeconds = strtotime($actualReturnStr) - strtotime($deadlineStr);
            $lateDays = max(1, (int)ceil($diffSeconds / 86400));
            $dendaPersen = $overridePercent;
            $dendaNominal = (int)round(((int)$rental['total_harga']) * ($dendaPersen / 100.0) * $lateDays);
        }

        $pdo->prepare("UPDATE rentals SET status = 'completed', waktu_masuk = NOW(), terlambat_hari = ?, denda_persen = ?, denda_nominal = ? WHERE id = ?")
            ->execute([$lateDays, $dendaPersen, $dendaNominal, $rentalId]);
        $pdo->prepare("UPDATE cars SET status = 'ready' WHERE id = ?")->execute([$rental['car_id']]);
        $pdo->commit();

        $msg = $dendaNominal > 0
            ? "Mobil tercatat MASUK kembali ke garasi! Terlambat {$lateDays} hari sehingga dikenakan denda {$dendaPersen}%/hari sebesar Rp " . number_format($dendaNominal, 0, ',', '.') . "."
            : 'Mobil tercatat MASUK tepat waktu kembali ke garasi dan status kembali READY!';
        echo json_encode([
            'status' => 'success',
            'message' => $msg,
            'late_days' => $lateDays,
            'denda_persen' => $dendaPersen,
            'denda_nominal' => $dendaNominal
        ]);
        break;
}
