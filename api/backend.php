<?php
header('Content-Type: application/json');
require_once '../config/koneksi.php';
require_once '../config/mail.php';

function jsonError(string $message, array $extra = []): void {
    echo json_encode(array_merge(['status' => 'error', 'message' => $message], $extra));
    exit;
}

function requireAuth(): array {
    if (empty($_SESSION['user']['id'])) {
        jsonError('Sesi login telah berakhir, silakan masuk kembali.');
    }
    return $_SESSION['user'];
}

function requireAdmin(): array {
    $user = requireAuth();
    if (($user['role'] ?? '') !== 'admin') {
        jsonError('Akses ditolak. Fitur ini khusus Administrator.');
    }
    return $user;
}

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
    $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('smtp_email', 'maulanasulthontijan@gmail.com')");
    $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('smtp_from_name', 'Nusantara Drive')");

    $pdo->exec("CREATE TABLE IF NOT EXISTS password_reset_otps (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        user_id INT(11) NOT NULL,
        email VARCHAR(100) NOT NULL,
        otp_hash VARCHAR(255) NOT NULL,
        attempts INT(11) DEFAULT 0,
        is_used TINYINT(1) DEFAULT 0,
        expires_at DATETIME NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        KEY idx_otp_email (email, is_used),
        CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function getLateFeePercent(PDO $pdo): float {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'late_fee_percent'");
    $stmt->execute();
    $val = $stmt->fetchColumn();
    return $val !== false ? max(0.0, (float)$val) : 10.0;
}

function getPublicFleetStats(PDO $pdo, array $cars): array {
    $total = count($cars);
    $ready = 0;
    $rented = 0;
    $minPrice = null;
    foreach ($cars as $car) {
        if (($car['status'] ?? '') === 'ready') {
            $ready++;
        } else {
            $rented++;
        }
        $price = (int)($car['harga_per_hari'] ?? 0);
        if ($minPrice === null || $price < $minPrice) {
            $minPrice = $price;
        }
    }
    $completedCount = (int)$pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'completed'")->fetchColumn();
    return [
        'total_cars' => $total,
        'ready_cars' => $ready,
        'rented_cars' => $rented,
        'completed_rentals' => $completedCount,
        'min_price' => $minPrice ?? 0,
    ];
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
            jsonError('Semua kolom wajib diisi!');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('Format alamat email tidak valid!');
        }
        if (strlen($pass) < 6) {
            jsonError('Kata sandi minimal 6 karakter!');
        }

        $cek = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $cek->execute([$email]);
        if ($cek->fetch()) {
            jsonError('Email sudah terdaftar!');
        }

        $member_id = '';
        $checkMemberStmt = $pdo->prepare("SELECT id FROM users WHERE member_id = ?");
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'ND-' . date('Y') . '-' . random_int(1000, 9999);
            $checkMemberStmt->execute([$candidate]);
            if (!$checkMemberStmt->fetch()) {
                $member_id = $candidate;
                break;
            }
        }
        if ($member_id === '') {
            $member_id = 'ND-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        }

        $hashed = password_hash($pass, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("INSERT INTO users (nama, email, no_hp, password, role, member_id) VALUES (?, ?, ?, ?, 'user', ?)");
        $stmt->execute([$nama, $email, $no_hp, $hashed, $member_id]);

        $userId = (int)$pdo->lastInsertId();
        $_SESSION['user'] = [
            'id' => $userId,
            'nama' => $nama,
            'email' => $email,
            'no_hp' => $no_hp,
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

        if (!$email || !$pass) {
            jsonError('Email dan kata sandi wajib diisi!');
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($pass, $user['password'])) {
            jsonError('Email atau kata sandi salah!');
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
        $sessionUser = requireAuth();
        $oldPass = (string)($input['old_password'] ?? '');
        $newPass = (string)($input['new_password'] ?? '');
        $confirmPass = (string)($input['confirm_password'] ?? '');

        if (strlen($newPass) < 6) {
            jsonError('Password baru minimal 6 karakter!');
        }
        if ($confirmPass !== '' && $newPass !== $confirmPass) {
            jsonError('Konfirmasi password baru tidak cocok!');
        }

        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$sessionUser['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($oldPass, $row['password'])) {
            jsonError('Password lama tidak sesuai!');
        }

        $newHashed = password_hash($newPass, PASSWORD_BCRYPT);
        $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $upd->execute([$newHashed, $sessionUser['id']]);

        $verifyUpd = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $verifyUpd->execute([$sessionUser['id']]);
        $updatedRow = $verifyUpd->fetch();
        if (!$updatedRow || !password_verify($newPass, $updatedRow['password'])) {
            jsonError('Gagal menyimpan password baru ke database MySQL.');
        }

        echo json_encode(['status' => 'success', 'message' => 'Password Anda berhasil diperbarui di database!']);
        break;

    // 4B. LUPA SANDI - KIRIM OTP KE GMAIL TERDAFTAR
    case 'request_password_otp':
        $email = strtolower(trim($input['email'] ?? ''));
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('Masukkan alamat email Gmail yang valid!');
        }

        $uStmt = $pdo->prepare("SELECT id, nama, email FROM users WHERE email = ?");
        $uStmt->execute([$email]);
        $user = $uStmt->fetch();

        if (!$user) {
            jsonError('Email tersebut belum terdaftar pada akun Nusantara Drive!');
        }

        // Batasi permintaan berulang maksimal setiap 60 detik
        $rateStmt = $pdo->prepare("SELECT created_at FROM password_reset_otps WHERE user_id = ? AND is_used = 0 AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND) ORDER BY id DESC LIMIT 1");
        $rateStmt->execute([$user['id']]);
        if ($rateStmt->fetch()) {
            jsonError('Kode OTP baru saja dikirim. Harap tunggu 60 detik sebelum meminta ulang OTP.');
        }

        $otpCode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpHash = password_hash($otpCode, PASSWORD_BCRYPT);

        $pdo->prepare("UPDATE password_reset_otps SET is_used = 1 WHERE user_id = ? AND is_used = 0")->execute([$user['id']]);

        $ins = $pdo->prepare("INSERT INTO password_reset_otps (user_id, email, otp_hash, attempts, is_used, expires_at) VALUES (?, ?, ?, 0, 0, DATE_ADD(NOW(), INTERVAL 10 MINUTE))");
        $ins->execute([$user['id'], $user['email'], $otpHash]);
        $otpId = (int)$pdo->lastInsertId();

        $smtpConfig = getGmailSmtpConfig($pdo);
        $mailRes = sendGmailOtpEmail($user['email'], $user['nama'], $otpCode, $smtpConfig);

        if (!$mailRes['success']) {
            $pdo->prepare("DELETE FROM password_reset_otps WHERE id = ?")->execute([$otpId]);
            jsonError($mailRes['error']);
        }

        unset($_SESSION['password_reset']);
        echo json_encode([
            'status' => 'success',
            'message' => "Kode OTP 6 digit telah dikirim ke email {$user['email']}. Silakan periksa Kotak Masuk atau folder Spam Gmail Anda (berlaku 10 menit)."
        ]);
        break;

    // 4C. LUPA SANDI - VERIFIKASI KODE OTP
    case 'verify_password_otp':
        $email = strtolower(trim($input['email'] ?? ''));
        $otp = preg_replace('/\s+/', '', trim((string)($input['otp'] ?? '')));

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('Alamat email tidak valid!');
        }
        if (!preg_match('/^\d{6}$/', $otp)) {
            jsonError('Kode OTP wajib berupa 6 digit angka!');
        }

        $stmt = $pdo->prepare("SELECT * FROM password_reset_otps WHERE email = ? AND is_used = 0 ORDER BY id DESC LIMIT 1");
        $stmt->execute([$email]);
        $otpRow = $stmt->fetch();

        if (!$otpRow) {
            jsonError('Kode OTP tidak ditemukan atau sudah digunakan. Silakan minta kode OTP baru.');
        }

        if (strtotime($otpRow['expires_at']) < time()) {
            $pdo->prepare("UPDATE password_reset_otps SET is_used = 1 WHERE id = ?")->execute([$otpRow['id']]);
            jsonError('Kode OTP sudah kedaluwarsa (lebih dari 10 menit). Silakan kirim ulang OTP.');
        }

        if ((int)$otpRow['attempts'] >= 5) {
            $pdo->prepare("UPDATE password_reset_otps SET is_used = 1 WHERE id = ?")->execute([$otpRow['id']]);
            jsonError('Terlalu banyak percobaan OTP salah. Silakan minta kode OTP baru.');
        }

        if (!password_verify($otp, $otpRow['otp_hash'])) {
            $newAttempts = (int)$otpRow['attempts'] + 1;
            $pdo->prepare("UPDATE password_reset_otps SET attempts = ? WHERE id = ?")->execute([$newAttempts, $otpRow['id']]);
            $sisa = max(0, 5 - $newAttempts);
            if ($sisa === 0) {
                $pdo->prepare("UPDATE password_reset_otps SET is_used = 1 WHERE id = ?")->execute([$otpRow['id']]);
                jsonError('Kode OTP salah 5 kali dan dinonaktifkan. Silakan minta OTP baru.');
            }
            jsonError("Kode OTP tidak sesuai! Sisa percobaan: {$sisa} kali.");
        }

        $_SESSION['password_reset'] = [
            'otp_id' => (int)$otpRow['id'],
            'user_id' => (int)$otpRow['user_id'],
            'email' => $otpRow['email'],
            'verified_at' => time()
        ];

        echo json_encode([
            'status' => 'success',
            'message' => 'Kode OTP terverifikasi! Silakan masukkan kata sandi baru Anda.'
        ]);
        break;

    // 4D. LUPA SANDI - SIMPAN KATA SANDI BARU SETELAH OTP TERVERIFIKASI
    case 'reset_password_with_otp':
        $email = strtolower(trim($input['email'] ?? ''));
        $otp = preg_replace('/\s+/', '', trim((string)($input['otp'] ?? '')));
        $newPass = (string)($input['new_password'] ?? '');
        $confirmPass = (string)($input['confirm_password'] ?? '');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonError('Alamat email tidak valid!');
        }
        if (strlen($newPass) < 6) {
            jsonError('Kata sandi baru minimal 6 karakter!');
        }
        if ($confirmPass !== '' && $newPass !== $confirmPass) {
            jsonError('Konfirmasi kata sandi baru tidak cocok!');
        }

        $sessionReset = $_SESSION['password_reset'] ?? null;
        $otpRow = null;

        if ($sessionReset && ($sessionReset['email'] ?? '') === $email && (time() - (int)$sessionReset['verified_at']) <= 900) {
            $stmt = $pdo->prepare("SELECT * FROM password_reset_otps WHERE id = ? AND email = ? AND is_used = 0");
            $stmt->execute([$sessionReset['otp_id'], $email]);
            $candidate = $stmt->fetch();
            if ($candidate && strtotime($candidate['expires_at']) >= time()) {
                $otpRow = $candidate;
            }
        }

        if (!$otpRow && preg_match('/^\d{6}$/', $otp)) {
            $stmt = $pdo->prepare("SELECT * FROM password_reset_otps WHERE email = ? AND is_used = 0 ORDER BY id DESC LIMIT 1");
            $stmt->execute([$email]);
            $candidate = $stmt->fetch();
            if ($candidate && strtotime($candidate['expires_at']) >= time() && (int)$candidate['attempts'] < 5 && password_verify($otp, $candidate['otp_hash'])) {
                $otpRow = $candidate;
            }
        }

        if (!$otpRow) {
            jsonError('Verifikasi OTP tidak valid atau sudah kedaluwarsa. Silakan ulangi proses OTP.');
        }

        $pdo->beginTransaction();
        try {
            $hashed = password_hash($newPass, PASSWORD_BCRYPT);
            $updUser = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updUser->execute([$hashed, $otpRow['user_id']]);

            $verifyUser = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $verifyUser->execute([$otpRow['user_id']]);
            $savedUser = $verifyUser->fetch();
            if (!$savedUser || !password_verify($newPass, $savedUser['password'])) {
                throw new Exception('Password tidak tersimpan di MySQL.');
            }

            $pdo->prepare("UPDATE password_reset_otps SET is_used = 1 WHERE user_id = ?")->execute([$otpRow['user_id']]);
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            jsonError('Gagal menyimpan kata sandi baru ke database.');
        }

        unset($_SESSION['password_reset']);
        echo json_encode([
            'status' => 'success',
            'message' => 'Kata sandi berhasil direset dan diperbarui di database! Silakan masuk menggunakan kata sandi baru Anda.'
        ]);
        break;

    // 5. AMBIL DATA DASHBOARD (PUBLIC & AUTHENTICATED)
    case 'get_state':
        $cars = $pdo->query("SELECT * FROM cars ORDER BY id ASC")->fetchAll();
        $publicStats = getPublicFleetStats($pdo, $cars);

        if (empty($_SESSION['user']['id'])) {
            echo json_encode([
                'status' => 'unauthenticated',
                'cars' => $cars,
                'public_stats' => $publicStats
            ]);
            exit;
        }

        $uStmt = $pdo->prepare("SELECT id, nama, email, no_hp, no_ktp, no_sim, alamat, foto_ktp, foto_sim, role, member_id, promo_claimed, promo_used FROM users WHERE id = ?");
        $uStmt->execute([$_SESSION['user']['id']]);
        $freshUser = $uStmt->fetch();

        if (!$freshUser) {
            unset($_SESSION['user']);
            echo json_encode([
                'status' => 'unauthenticated',
                'cars' => $cars,
                'public_stats' => $publicStats
            ]);
            exit;
        }

        $_SESSION['user'] = $freshUser;
        $lateFeePercent = getLateFeePercent($pdo);
        $extra = [];

        if ($freshUser['role'] === 'admin') {
            $rentals = $pdo->query("
                SELECT r.*, u.nama AS user_name, u.member_id, u.no_hp, u.no_ktp, u.no_sim, u.alamat, u.foto_ktp, u.foto_sim, c.nama_mobil, c.kategori, c.transmisi, c.kapasitas, c.harga_per_hari
                FROM rentals r 
                JOIN users u ON r.user_id = u.id 
                JOIN cars c ON r.car_id = c.id 
                ORDER BY COALESCE(r.waktu_keluar, r.waktu_perjanjian) DESC, r.id DESC
            ")->fetchAll();

            $smtpCfg = getGmailSmtpConfig($pdo);
            $extra['smtp_settings'] = [
                'email' => $smtpCfg['email'],
                'from_name' => $smtpCfg['from_name'],
                'configured' => ($smtpCfg['email'] !== '' && $smtpCfg['app_password'] !== '')
            ];
        } else {
            $rStmt = $pdo->prepare("
                SELECT r.*, c.nama_mobil, c.kategori, c.transmisi, c.kapasitas, c.harga_per_hari
                FROM rentals r 
                JOIN cars c ON r.car_id = c.id 
                WHERE r.user_id = ? 
                ORDER BY COALESCE(r.waktu_keluar, r.waktu_perjanjian) DESC, r.id DESC
            ");
            $rStmt->execute([$freshUser['id']]);
            $rentals = $rStmt->fetchAll();
        }

        echo json_encode(array_merge([
            'status' => 'authenticated',
            'user' => $freshUser,
            'cars' => $cars,
            'rentals' => $rentals,
            'public_stats' => $publicStats,
            'settings' => [
                'late_fee_percent' => $lateFeePercent
            ]
        ], $extra));
        break;

    // 6. KLAIM PROMO KARTU MEMBER (15%, SEKALI PAKAI)
    case 'claim_promo':
        $sessionUser = requireAuth();
        $uCheck = $pdo->prepare("SELECT promo_claimed, promo_used FROM users WHERE id = ?");
        $uCheck->execute([$sessionUser['id']]);
        $uRow = $uCheck->fetch();
        if ($uRow && (int)$uRow['promo_used'] === 1) {
            jsonError('Voucher promo pengguna baru hanya berlaku 1 kali dan sudah terpakai!');
        }
        $stmt = $pdo->prepare("UPDATE users SET promo_claimed = 1 WHERE id = ?");
        $stmt->execute([$sessionUser['id']]);
        $_SESSION['user']['promo_claimed'] = 1;
        echo json_encode(['status' => 'success', 'message' => 'Promo Diskon 15% (1x pakai) berhasil diklaim!']);
        break;

    // 6B. SIMPAN DATA PELENGKAPAN KTP, SIM & ALAMAT USER
    case 'save_documents':
        $sessionUser = requireAuth();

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
        $sessionUser = requireAuth();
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
        $sessionUser = requireAuth();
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
        requireAdmin();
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
        $sessionUser = requireAuth();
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
        $sessionUser = requireAuth();
        $rentalId = trim($input['rental_id'] ?? '');

        $rStmt = $pdo->prepare("SELECT * FROM rentals WHERE id = ? AND user_id = ?");
        $rStmt->execute([$rentalId, $sessionUser['id']]);
        $rental = $rStmt->fetch();

        if (!$rental) {
            jsonError('Data penyewaan tidak ditemukan!');
        }
        if ($rental['status'] !== 'active') {
            jsonError('Hanya penyewaan aktif yang dapat dikonfirmasi pengembaliannya.');
        }

        $pdo->prepare("UPDATE rentals SET status = 'return_requested', waktu_user_kembali = NOW() WHERE id = ?")->execute([$rentalId]);
        echo json_encode(['status' => 'success', 'message' => 'Konfirmasi pengembalian mobil dikirim! Admin akan mengecek kondisi unit & batas waktu sewa.']);
        break;

    // 7F. ADMIN: ATUR PERSENTASE DENDA KETERLAMBATAN
    case 'update_late_fee_setting':
        requireAdmin();
        $percent = max(0.0, min(1000.0, (float)($input['late_fee_percent'] ?? 10)));
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('late_fee_percent', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $stmt->execute([(string)$percent]);

        echo json_encode(['status' => 'success', 'message' => "Pengaturan denda keterlambatan berhasil diubah menjadi {$percent}% per hari keterlambatan."]);
        break;

    // 7G. ADMIN: SIMPAN KONFIGURASI SMTP GMAIL UNTUK OTP LUPA SANDI
    case 'update_smtp_settings':
        requireAdmin();
        $smtpEmail = strtolower(trim($input['smtp_email'] ?? ''));
        $smtpAppPass = preg_replace('/\s+/', '', trim((string)($input['smtp_app_password'] ?? '')));
        $smtpFromName = trim($input['smtp_from_name'] ?? 'Nusantara Drive');

        if ($smtpEmail === '' || !filter_var($smtpEmail, FILTER_VALIDATE_EMAIL)) {
            jsonError('Masukkan alamat email Gmail pengirim yang valid!');
        }
        if ($smtpFromName === '') {
            $smtpFromName = 'Nusantara Drive';
        }

        $upsert = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $upsert->execute(['smtp_email', $smtpEmail]);
        $upsert->execute(['smtp_from_name', $smtpFromName]);

        if ($smtpAppPass !== '') {
            $upsert->execute(['smtp_app_password', $smtpAppPass]);
        } else {
            $existing = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'smtp_app_password'")->fetchColumn();
            if (!$existing) {
                jsonError('Google App Password (16 digit) wajib diisi saat pertama kali mengaktifkan SMTP Gmail!');
            }
        }

        echo json_encode(['status' => 'success', 'message' => 'Pengaturan SMTP Gmail untuk OTP berhasil disimpan!']);
        break;

    // 7H. ADMIN: TES PENGIRIMAN EMAIL OTP GMAIL
    case 'test_smtp_settings':
        $adminUser = requireAdmin();
        $testTarget = strtolower(trim($input['test_email'] ?? ''));
        $smtpConfig = getGmailSmtpConfig($pdo);

        if ($testTarget === '') {
            $testTarget = $smtpConfig['email'] ?: $adminUser['email'];
        }
        if (!filter_var($testTarget, FILTER_VALIDATE_EMAIL)) {
            jsonError('Alamat email tujuan tes tidak valid!');
        }

        $sampleOtp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $res = sendGmailOtpEmail($testTarget, $adminUser['nama'] ?? 'Admin', $sampleOtp, $smtpConfig);

        if (!$res['success']) {
            jsonError($res['error']);
        }

        echo json_encode(['status' => 'success', 'message' => "Email uji coba OTP berhasil dikirim ke {$testTarget}! Periksa kotak masuk Gmail Anda."]);
        break;

    // 8. ADMIN: TAMBAH ARMADA MOBIL BARU + UPLOAD DARI FILE EXPLORER
    case 'add_car':
        requireAdmin();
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
        requireAdmin();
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
        requireAdmin();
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
        requireAdmin();
        $carId = $input['car_id'];
        $price = max(50000, (int)$input['price']);

        $stmt = $pdo->prepare("UPDATE cars SET harga_per_hari = ? WHERE id = ?");
        $stmt->execute([$price, $carId]);
        echo json_encode(['status' => 'success', 'message' => 'Harga sewa berhasil diperbarui!']);
        break;

    // 12. ADMIN: KONFIRMASI MOBIL MASUK GARASI & HITUNG DENDA KETERLAMBATAN
    case 'return_car':
        requireAdmin();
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
            jsonError('Pesanan tidak valid untuk dikonfirmasi pengembaliannya.');
        }

        $sqlNow = $pdo->query("SELECT NOW()")->fetchColumn();
        $actualReturnStr = $rental['waktu_user_kembali'] ?: $sqlNow;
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

    default:
        jsonError('Aksi API tidak dikenal.');
        break;
}
