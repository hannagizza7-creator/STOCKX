<?php
require '_bootstrap.php';
require_once __DIR__.'/../services/WhatsAppService.php';

try {
    $uid = require_user($pdo);
    $b = body();
    $message = trim((string)($b['message'] ?? ''));
    $phone = preg_replace('/\\D+/', '', (string)($b['phone'] ?? ''));
    $consent = filter_var($b['consent'] ?? false, FILTER_VALIDATE_BOOLEAN);

    if (!$consent) {
        respond(['success' => false, 'error' => 'Persetujuan notifikasi WhatsApp belum diberikan.'], 403);
    }
    if (strlen($phone) < 8 || strlen($phone) > 15 || $message === '' || strlen($message) > 4000) {
        respond(['success' => false, 'error' => 'Nomor WhatsApp atau isi pesan tidak valid.'], 422);
    }

    // Simpan nomor yang dikonfirmasi pengguna agar dapat dipakai pada notifikasi berikutnya.
    $save = $pdo->prepare(
        'INSERT INTO user_settings(user_id, whatsapp_number, whatsapp_consent, language, theme)
         VALUES(?, ?, 1, \'id\', \'dark\')
         ON DUPLICATE KEY UPDATE whatsapp_number=VALUES(whatsapp_number), whatsapp_consent=1'
    );
    $save->execute([$uid, $phone]);

    $result = WhatsAppService::send($phone, $message);
    $pdo->prepare('INSERT INTO whatsapp_logs(user_id,phone,message,status,response_json) VALUES(?,?,?,?,?)')
        ->execute([$uid, $phone, $message, $result['sent'] ? 'sent' : 'failed', json_encode($result)]);

    respond(['success' => (bool)$result['sent'], 'result' => $result], $result['sent'] ? 200 : 502);
} catch (Throwable $e) {
    respond(['success' => false, 'error' => 'WhatsApp notification failed.'], 500);
}
