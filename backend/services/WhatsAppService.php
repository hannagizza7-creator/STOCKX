<?php
declare(strict_types=1);
final class WhatsAppService {
    private static function digits(string $number): string {
        return preg_replace('/\D+/', '', $number) ?? '';
    }

    public static function send(string $to, string $message): array {
        $cfg = require __DIR__ . '/../config/whatsapp.php';
        $provider = strtolower((string)($cfg['provider'] ?? 'meta'));
        $recipient = self::digits($to);
        if (strlen($recipient) < 8 || strlen($recipient) > 15) {
            return ['sent' => false, 'reason' => 'invalid_recipient_number'];
        }
        if (!function_exists('curl_init')) {
            return ['sent' => false, 'reason' => 'PHP cURL extension is not enabled'];
        }
        if ($message === '' || strlen($message) > 4000) {
            return ['sent' => false, 'reason' => 'message_empty_or_too_long'];
        }

        if ($provider === 'twilio') {
            return self::sendTwilio($cfg, $recipient, $message);
        }
        if ($provider === 'meta') {
            return self::sendMeta($cfg, $recipient, $message);
        }
        return ['sent' => false, 'reason' => 'unsupported_whatsapp_provider'];
    }

    private static function request(string $url, array $options): array {
        $ch = curl_init($url);
        curl_setopt_array($ch, $options + [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 25]);
        $body = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        $decoded = json_decode((string)$body, true);
        return ['http_status' => $http, 'body' => $decoded, 'raw_body' => (string)$body, 'curl_error' => $error];
    }

    private static function sendTwilio(array $cfg, string $to, string $message): array {
        $sid = trim((string)($cfg['twilio_account_sid'] ?? ''));
        $token = trim((string)($cfg['twilio_auth_token'] ?? ''));
        $from = trim((string)($cfg['twilio_whatsapp_from'] ?? ''));
        if ($sid === '' || $token === '' || $from === '') {
            return ['sent' => false, 'reason' => 'twilio_not_configured'];
        }
        if (!str_starts_with($from, 'whatsapp:')) $from = 'whatsapp:' . $from;
        $toAddress = 'whatsapp:+' . $to;
        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json';
        $result = self::request($url, [
            CURLOPT_POST => true,
            CURLOPT_USERPWD => $sid . ':' . $token,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_POSTFIELDS => http_build_query(['From' => $from, 'To' => $toAddress, 'Body' => $message]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $data = $result['body'] ?? [];
        $messageId = $data['sid'] ?? null;
        $ok = $result['http_status'] >= 200 && $result['http_status'] < 300 && is_string($messageId) && $messageId !== '';
        return [
            'sent' => $ok,
            'provider' => 'twilio',
            'http_status' => $result['http_status'],
            'message_id' => $messageId,
            'response' => $data ?: $result['raw_body'],
            'error' => $result['curl_error'] ?: ($ok ? null : ($data['message'] ?? $data['error_message'] ?? 'Twilio rejected the message')),
        ];
    }

    private static function sendMeta(array $cfg, string $to, string $message): array {
        if (empty($cfg['token']) || empty($cfg['phone_number_id'])) {
            return ['sent' => false, 'reason' => 'meta_not_configured'];
        }
        $version = $cfg['api_version'] ?? 'v21.0';
        $url = 'https://graph.facebook.com/' . rawurlencode($version) . '/' . rawurlencode($cfg['phone_number_id']) . '/messages';
        if (!empty($cfg['template_name'])) {
            $payload = ['messaging_product'=>'whatsapp','to'=>$to,'type'=>'template','template'=>[
                'name'=>$cfg['template_name'],'language'=>['code'=>$cfg['template_language'] ?? 'id'],
                'components'=>[['type'=>'body','parameters'=>[['type'=>'text','text'=>substr($message,0,1024)]]]]
            ]];
        } else {
            $payload = ['messaging_product'=>'whatsapp','to'=>$to,'type'=>'text','text'=>['preview_url'=>false,'body'=>$message]];
        }
        $result = self::request($url, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $cfg['token'], 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        $data = $result['body'] ?? [];
        $messageId = $data['messages'][0]['id'] ?? null;
        $ok = $result['http_status'] >= 200 && $result['http_status'] < 300 && !empty($messageId);
        return [
            'sent' => $ok, 'provider' => 'meta', 'http_status' => $result['http_status'],
            'message_id' => $messageId, 'response' => $data ?: $result['raw_body'],
            'error' => $result['curl_error'] ?: ($ok ? null : ($data['error']['message'] ?? 'Meta API rejected the message')),
        ];
    }
}
