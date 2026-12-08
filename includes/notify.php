<?php
// Sends a short alert to a resident. Never throws: a failed alert must not block a report or an update.

function notify_log(string $line): void {
    $dir = __DIR__ . '/../storage';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    @file_put_contents($dir . '/notifications.log', '[' . date('Y-m-d H:i:s') . '] ' . $line . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function normalize_phone(string $c): ?string {
    $c = preg_replace('/[\s\-]/', '', $c);
    if (preg_match('/^0([17]\d{8})$/', $c, $m)) return '+254' . $m[1];
    if (preg_match('/^\+?254([17]\d{8})$/', $c, $m)) return '+254' . $m[1];
    return null;
}

function send_sms(string $to, string $text): bool {
    if (AT_API_KEY === '' || !function_exists('curl_init')) { notify_log("SMS NOT SENT (set AT_API_KEY, enable curl) to $to"); return false; }
    $url = AT_SANDBOX ? 'https://api.sandbox.africastalking.com/version1/messaging' : 'https://api.africastalking.com/version1/messaging';
    $fields = ['username' => AT_USERNAME, 'to' => $to, 'message' => mb_substr($text, 0, 300)];
    if (AT_SENDER !== '') $fields['from'] = AT_SENDER;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($fields),
        CURLOPT_HTTPHEADER => ['apiKey: ' . AT_API_KEY, 'Accept: application/json'],
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8,
    ]);
    $resp = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $ok = $code >= 200 && $code < 300;
    notify_log(($ok ? 'SMS sent' : 'SMS FAILED') . " to $to (HTTP $code)");
    return $ok;
}

function send_email(string $to, string $subject, string $body): bool {
    $headers = 'From: ' . APP_NAME . ' <' . NOTIFY_FROM . ">\r\nContent-Type: text/plain; charset=UTF-8";
    $ok = @mail($to, $subject, $body, $headers);
    notify_log(($ok ? 'Email sent' : 'Email FAILED (check sendmail/SMTP settings)') . " to $to");
    return $ok;
}

function notify_resident(string $contact, string $name, string $message, string $subject): void {
    try {
        $phone = normalize_phone($contact);
        $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL);
        if (NOTIFY_MODE !== 'live') {
            notify_log('LOG ONLY -> ' . $contact . ' | ' . $message);
            return;
        }
        if ($phone) send_sms($phone, $message);
        elseif ($isEmail) send_email($contact, $subject, "Hello $name,\n\n$message\n\n" . APP_NAME);
    } catch (Throwable $e) {
        notify_log('Notification error: ' . $e->getMessage());
    }
}
