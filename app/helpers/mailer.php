<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function find_ca_bundle(): ?string {
    $certLocations = function_exists('openssl_get_cert_locations') ? openssl_get_cert_locations() : [];
    $candidates = [
        env('SMTP_CAFILE'),
        ini_get('openssl.cafile') ?: null,
        $certLocations['default_cert_file'] ?? null,
        'C:/laragon/etc/ssl/cacert.pem',
        'C:/xampp/apache/bin/curl-ca-bundle.crt',
    ];

    foreach ($candidates as $path) {
        if (is_string($path) && $path !== '' && is_file($path)) {
            return $path;
        }
    }
    return null;
}

function smtp_read_response($socket): array {
    $fullText = '';
    $code = 0;

    while (($line = fgets($socket, 2048)) !== false) {
        $fullText .= $line;
        if (strlen($line) >= 3 && ctype_digit(substr($line, 0, 3))) {
            $code = (int)substr($line, 0, 3);
        }
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }

    return ['code' => $code, 'text' => trim($fullText)];
}

function smtp_command($socket, string $command, array $expectedCodes): array {
    if (fwrite($socket, $command . "\r\n") === false) {
        return ['ok' => false, 'code' => 0, 'text' => 'Gagal menulis perintah ke server SMTP.'];
    }
    $resp = smtp_read_response($socket);
    return [
        'ok' => in_array($resp['code'], $expectedCodes, true),
        'code' => $resp['code'],
        'text' => $resp['text'],
    ];
}

function smtp_clean_header(string $value): string {
    return trim((string)preg_replace('/[\r\n]+/', ' ', $value));
}

function smtp_encode_header(string $value): string {
    $clean = smtp_clean_header($value);
    if ($clean === '') {
        return '';
    }
    return '=?UTF-8?B?' . base64_encode($clean) . '?=';
}

function smtp_send_mail(string $toEmail, string $toName, string $subject, string $htmlBody): array {
    $toEmail = trim($toEmail);
    if ($toEmail === '' || preg_match('/[\r\n]/', $toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Alamat email tujuan tidak valid.'];
    }

    $host = trim((string)env('SMTP_HOST', 'smtp.gmail.com'));
    $port = (int)env('SMTP_PORT', '587');
    $encryption = strtolower(trim((string)env('SMTP_ENCRYPTION', 'tls')));
    $user = trim((string)env('SMTP_USER', ''));
    $pass = (string)env('SMTP_PASS', '');
    $fromEmail = smtp_clean_header((string)env('SMTP_FROM_EMAIL', $user));
    $fromName = smtp_clean_header((string)env('SMTP_FROM_NAME', 'FinanceNote'));

    if ($host === '' || $port <= 0 || $user === '' || $pass === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Konfigurasi SMTP di file .env belum lengkap.'];
    }

    $authPass = stripos($host, 'gmail.com') !== false
        ? (string)preg_replace('/\s+/', '', $pass)
        : $pass;

    $sslOptions = [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'peer_name' => $host,
    ];
    $caFile = find_ca_bundle();
    if ($caFile !== null) {
        $sslOptions['cafile'] = $caFile;
    }

    $context = stream_context_create(['ssl' => $sslOptions]);
    $scheme = ($encryption === 'ssl' || $port === 465) ? 'ssl' : 'tcp';
    $errno = 0;
    $errstr = '';

    $socket = @stream_socket_client(
        "{$scheme}://{$host}:{$port}",
        $errno,
        $errstr,
        15,
        STREAM_CLIENT_CONNECT,
        $context
    );

    if (!$socket) {
        return ['success' => false, 'error' => "Gagal terhubung ke server SMTP ({$errno}: {$errstr})."];
    }

    stream_set_timeout($socket, 15);

    $closeWithError = static function (string $message) use ($socket): array {
        if (is_resource($socket)) {
            @fclose($socket);
        }
        return ['success' => false, 'error' => $message];
    };

    $greeting = smtp_read_response($socket);
    if ($greeting['code'] !== 220) {
        return $closeWithError('Server SMTP tidak siap: ' . $greeting['text']);
    }

    $ehlo = smtp_command($socket, 'EHLO localhost', [250]);
    if (!$ehlo['ok']) {
        return $closeWithError('Perintah EHLO gagal: ' . $ehlo['text']);
    }

    if ($encryption === 'tls' && $scheme === 'tcp') {
        $startTls = smtp_command($socket, 'STARTTLS', [220]);
        if (!$startTls['ok']) {
            return $closeWithError('STARTTLS gagal: ' . $startTls['text']);
        }

        $cryptoOk = @stream_socket_enable_crypto(
            $socket,
            true,
            STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT
        );
        if ($cryptoOk !== true) {
            return $closeWithError('Gagal mengaktifkan enkripsi TLS ke server SMTP.');
        }

        $ehloTls = smtp_command($socket, 'EHLO localhost', [250]);
        if (!$ehloTls['ok']) {
            return $closeWithError('EHLO setelah TLS gagal: ' . $ehloTls['text']);
        }
    }

    $authStart = smtp_command($socket, 'AUTH LOGIN', [334]);
    if (!$authStart['ok']) {
        return $closeWithError('AUTH LOGIN ditolak: ' . $authStart['text']);
    }

    $authUser = smtp_command($socket, base64_encode($user), [334]);
    if (!$authUser['ok']) {
        return $closeWithError('Username SMTP ditolak: ' . $authUser['text']);
    }

    $authPassResp = smtp_command($socket, base64_encode($authPass), [235]);
    if (!$authPassResp['ok']) {
        return $closeWithError('Autentikasi SMTP gagal: ' . $authPassResp['text']);
    }

    $mailFrom = smtp_command($socket, "MAIL FROM:<{$fromEmail}>", [250]);
    if (!$mailFrom['ok']) {
        return $closeWithError('MAIL FROM ditolak: ' . $mailFrom['text']);
    }

    $rcptTo = smtp_command($socket, "RCPT TO:<{$toEmail}>", [250, 251]);
    if (!$rcptTo['ok']) {
        return $closeWithError('RCPT TO ditolak: ' . $rcptTo['text']);
    }

    $dataStart = smtp_command($socket, 'DATA', [354]);
    if (!$dataStart['ok']) {
        return $closeWithError('DATA ditolak: ' . $dataStart['text']);
    }

    $encodedFromName = smtp_encode_header($fromName);
    $encodedToName = smtp_encode_header($toName);
    $fromHeader = $encodedFromName !== '' ? "{$encodedFromName} <{$fromEmail}>" : "<{$fromEmail}>";
    $toHeader = $encodedToName !== '' ? "{$encodedToName} <{$toEmail}>" : "<{$toEmail}>";

    $headers = [
        'Date: ' . date('r'),
        'From: ' . $fromHeader,
        'To: ' . $toHeader,
        'Subject: ' . smtp_encode_header($subject),
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];

    $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody), 76, "\r\n") . "\r\n.";
    $sendData = smtp_command($socket, $payload, [250]);
    if (!$sendData['ok']) {
        return $closeWithError('Pengiriman isi email gagal: ' . $sendData['text']);
    }

    smtp_command($socket, 'QUIT', [221, 250]);
    fclose($socket);

    return ['success' => true, 'error' => ''];
}

function send_otp_email(string $toEmail, string $toName, string $otpCode, int $expiryMinutes, string $purposeLabel): array {
    $safeName = e($toName !== '' ? $toName : 'Pengguna');
    $safeOtp = e($otpCode);
    $safePurpose = e($purposeLabel);
    $subject = "Kode OTP {$purposeLabel} - FinanceNote";

    $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:24px;background:#f5f7fc;font-family:Arial,sans-serif;color:#172033;">
  <div style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #e8ecf4;border-radius:12px;padding:28px;">
    <h2 style="margin:0 0 12px;color:#172554;">FinanceNote</h2>
    <p style="margin:0 0 14px;font-size:14px;line-height:1.6;">Halo <strong>{$safeName}</strong>,</p>
    <p style="margin:0 0 18px;font-size:14px;line-height:1.6;">
      Gunakan kode OTP berikut untuk menyelesaikan proses <strong>{$safePurpose}</strong>:
    </p>
    <div style="margin:0 0 18px;padding:16px;text-align:center;background:#edf2ff;border-radius:10px;font-size:28px;font-weight:700;letter-spacing:8px;color:#3157d5;">
      {$safeOtp}
    </div>
    <p style="margin:0 0 8px;font-size:13px;color:#4d5870;">
      Kode berlaku selama <strong>{$expiryMinutes} menit</strong> dan maksimal 5 kali percobaan.
    </p>
    <p style="margin:0;font-size:12px;color:#7c879b;">
      Jangan bagikan kode ini kepada siapa pun. Abaikan email ini jika kamu tidak merasa melakukan permintaan ini.
    </p>
  </div>
</body>
</html>
HTML;

    return smtp_send_mail($toEmail, $toName, $subject, $htmlBody);
}
