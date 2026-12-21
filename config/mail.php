<?php

function getGmailSmtpConfig(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('smtp_email', 'smtp_app_password', 'smtp_from_name')");
    $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

    $defaultSenderEmail = 'maulanasulthontijan@gmail.com';
    $envEmail = getenv('GMAIL_SMTP_USER') ?: $defaultSenderEmail;
    $envPass = getenv('GMAIL_SMTP_PASS') ?: '';
    $envName = getenv('GMAIL_SMTP_NAME') ?: 'Nusantara Drive';

    $email = trim((string)($rows['smtp_email'] ?? ''));
    $pass = trim((string)($rows['smtp_app_password'] ?? ''));
    $fromName = trim((string)($rows['smtp_from_name'] ?? ''));

    return [
        'host' => 'smtp.gmail.com',
        'port' => 465,
        'encryption' => 'ssl',
        'email' => $email !== '' ? $email : $envEmail,
        'app_password' => preg_replace('/\s+/', '', $pass !== '' ? $pass : $envPass),
        'from_name' => $fromName !== '' ? $fromName : $envName,
    ];
}

function smtpReadResponse($socket): array
{
    $fullResponse = '';
    $code = 0;

    while (!feof($socket)) {
        $line = fgets($socket, 1024);
        if ($line === false) {
            break;
        }
        $fullResponse .= $line;
        if (preg_match('/^(\d{3})([\s-])/', $line, $m)) {
            $code = (int)$m[1];
            if ($m[2] === ' ') {
                break;
            }
        } else {
            break;
        }
    }

    return [$code, trim($fullResponse)];
}

function smtpCommand($socket, string $command, array $expectedCodes): array
{
    if (fwrite($socket, $command . "\r\n") === false) {
        return [false, 0, 'Gagal mengirim perintah ke server SMTP.'];
    }
    [$code, $msg] = smtpReadResponse($socket);
    if (!in_array($code, $expectedCodes, true)) {
        return [false, $code, $msg];
    }
    return [true, $code, $msg];
}

function sendGmailOtpEmail(string $toEmail, string $toName, string $otpCode, array $smtpConfig): array
{
    $smtpUser = trim((string)($smtpConfig['email'] ?? ''));
    $smtpPass = trim((string)($smtpConfig['app_password'] ?? ''));
    $fromName = str_replace(["\r", "\n"], '', trim((string)($smtpConfig['from_name'] ?? 'Nusantara Drive')));
    $host = (string)($smtpConfig['host'] ?? 'smtp.gmail.com');
    $port = (int)($smtpConfig['port'] ?? 465);

    if ($smtpUser === '' || $smtpPass === '') {
        $senderLabel = $smtpUser !== '' ? $smtpUser : 'maulanasulthontijan@gmail.com';
        return [
            'success' => false,
            'error' => "Email pengirim ({$senderLabel}) sudah disiapkan, tetapi Google App Password (16 digit) belum diisi. Admin perlu mengisi Google App Password pada Pengaturan SMTP Gmail di Panel Admin."
        ];
    }

    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Alamat email tujuan tidak valid.'];
    }

    $safeToName = str_replace(["\r", "\n", '"'], '', $toName ?: $toEmail);
    $safeOtp = preg_replace('/[^0-9]/', '', $otpCode);

    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ]
    ]);

    $errno = 0;
    $errstr = '';
    $activePort = $port;
    $transport = $activePort === 465 ? "ssl://{$host}:{$activePort}" : "tcp://{$host}:{$activePort}";
    $socket = @stream_socket_client($transport, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);

    // Fallback otomatis ke port 587 (STARTTLS) jika port 465 diblokir firewall
    if (!$socket && $activePort === 465) {
        $activePort = 587;
        $socket = @stream_socket_client("tcp://{$host}:587", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    }

    if (!$socket) {
        return [
            'success' => false,
            'error' => "Tidak dapat terhubung ke server Gmail SMTP ({$errstr}). Pastikan koneksi internet aktif."
        ];
    }

    stream_set_timeout($socket, 15);

    try {
        [$greetCode, $greetMsg] = smtpReadResponse($socket);
        if ($greetCode !== 220) {
            fclose($socket);
            return ['success' => false, 'error' => "Server SMTP tidak siap: {$greetMsg}"];
        }

        $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
        [$ok, , $msg] = smtpCommand($socket, "EHLO {$ehloHost}", [250]);
        if (!$ok) {
            fclose($socket);
            return ['success' => false, 'error' => "EHLO gagal: {$msg}"];
        }

        if ($activePort === 587) {
            [$ok, , $msg] = smtpCommand($socket, 'STARTTLS', [220]);
            if (!$ok) {
                fclose($socket);
                return ['success' => false, 'error' => "STARTTLS gagal: {$msg}"];
            }
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                return ['success' => false, 'error' => 'Gagal mengaktifkan enkripsi TLS ke Gmail.'];
            }
            [$ok, , $msg] = smtpCommand($socket, "EHLO {$ehloHost}", [250]);
            if (!$ok) {
                fclose($socket);
                return ['success' => false, 'error' => "EHLO setelah STARTTLS gagal: {$msg}"];
            }
        }

        [$ok, , $msg] = smtpCommand($socket, 'AUTH LOGIN', [334]);
        if (!$ok) {
            fclose($socket);
            return ['success' => false, 'error' => "AUTH LOGIN gagal: {$msg}"];
        }

        [$ok, , $msg] = smtpCommand($socket, base64_encode($smtpUser), [334]);
        if (!$ok) {
            fclose($socket);
            return ['success' => false, 'error' => "Username Gmail ditolak: {$msg}"];
        }

        [$ok, , $msg] = smtpCommand($socket, base64_encode($smtpPass), [235]);
        if (!$ok) {
            fclose($socket);
            return ['success' => false, 'error' => 'Autentikasi Gmail gagal. Pastikan menggunakan Google App Password 16 digit (bukan password login Gmail biasa).'];
        }

        [$ok, , $msg] = smtpCommand($socket, "MAIL FROM:<{$smtpUser}>", [250]);
        if (!$ok) {
            fclose($socket);
            return ['success' => false, 'error' => "MAIL FROM gagal: {$msg}"];
        }

        [$ok, , $msg] = smtpCommand($socket, "RCPT TO:<{$toEmail}>", [250, 251]);
        if (!$ok) {
            fclose($socket);
            return ['success' => false, 'error' => "RCPT TO gagal: {$msg}"];
        }

        [$ok, , $msg] = smtpCommand($socket, 'DATA', [354]);
        if (!$ok) {
            fclose($socket);
            return ['success' => false, 'error' => "DATA gagal: {$msg}"];
        }

        $subject = 'Kode OTP Reset Password - Nusantara Drive';
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $messageId = '<otp-' . bin2hex(random_bytes(8)) . '@nusantaradrive.local>';

        $htmlBody = '<!DOCTYPE html><html lang="id"><body style="font-family:Arial,sans-serif;background:#f8fafc;padding:24px;color:#0f172a;">'
            . '<div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:16px;border:1px solid #e2e8f0;padding:28px;">'
            . '<h2 style="margin:0 0 8px;color:#1d4ed8;">Nusantara Drive</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;color:#475569;">Halo <strong>' . htmlspecialchars($safeToName, ENT_QUOTES, 'UTF-8') . '</strong>,</p>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;">Kami menerima permintaan reset kata sandi untuk akun Anda yang terdaftar di <strong>Nusantara Drive</strong>. Gunakan kode OTP berikut untuk melanjutkan:</p>'
            . '<div style="background:#eff6ff;border:2px dashed #3b82f6;border-radius:12px;padding:18px;text-align:center;margin:20px 0;">'
            . '<span style="font-size:32px;font-weight:800;letter-spacing:8px;color:#1e3a8a;font-family:monospace;">' . $safeOtp . '</span>'
            . '</div>'
            . '<p style="margin:0 0 8px;font-size:13px;color:#64748b;">Kode OTP ini berlaku selama <strong>10 menit</strong> dan hanya dapat digunakan satu kali.</p>'
            . '<p style="margin:0;font-size:12px;color:#94a3b8;">Abaikan email ini jika Anda tidak pernah meminta reset kata sandi.</p>'
            . '</div></body></html>';

        $headers = [
            "Date: " . date('r'),
            "From: {$encodedFromName} <{$smtpUser}>",
            "Reply-To: {$encodedFromName} <{$smtpUser}>",
            "To: \"{$safeToName}\" <{$toEmail}>",
            "Subject: {$encodedSubject}",
            "Message-ID: {$messageId}",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: base64",
        ];

        $bodyEncoded = chunk_split(base64_encode($htmlBody));
        $rawData = implode("\r\n", $headers) . "\r\n\r\n" . $bodyEncoded;
        // Dot-stuffing per RFC 5321
        $rawData = preg_replace('/^\./m', '..', $rawData);

        if (fwrite($socket, $rawData . "\r\n.\r\n") === false) {
            fclose($socket);
            return ['success' => false, 'error' => 'Gagal mengirim isi email OTP.'];
        }

        [$dataCode, $dataMsg] = smtpReadResponse($socket);
        smtpCommand($socket, 'QUIT', [221, 250]);
        fclose($socket);

        if ($dataCode !== 250) {
            return ['success' => false, 'error' => "Pengiriman email OTP ditolak server: {$dataMsg}"];
        }

        return ['success' => true, 'error' => ''];
    } catch (Throwable $e) {
        if (is_resource($socket)) {
            fclose($socket);
        }
        return ['success' => false, 'error' => 'Kesalahan SMTP: ' . $e->getMessage()];
    }
}
