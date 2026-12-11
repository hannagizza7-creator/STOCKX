<?php
declare(strict_types=1);
$localFile = __DIR__ . '/whatsapp.local.php';
$local = is_file($localFile) ? require $localFile : [];
if (!is_array($local)) $local = [];
return [
    // Select: twilio or meta. Credentials are server-side only.
    'provider' => $local['provider'] ?? (getenv('WHATSAPP_PROVIDER') ?: 'meta'),
    // Meta Cloud API
    'token' => $local['token'] ?? (getenv('WHATSAPP_TOKEN') ?: ''),
    'phone_number_id' => $local['phone_number_id'] ?? (getenv('WHATSAPP_PHONE_NUMBER_ID') ?: ''),
    'api_version' => $local['api_version'] ?? (getenv('WHATSAPP_API_VERSION') ?: 'v21.0'),
    'template_name' => $local['template_name'] ?? (getenv('WHATSAPP_TEMPLATE_NAME') ?: ''),
    'template_language' => $local['template_language'] ?? (getenv('WHATSAPP_TEMPLATE_LANGUAGE') ?: 'id'),
    // Twilio WhatsApp API
    'twilio_account_sid' => $local['twilio_account_sid'] ?? (getenv('TWILIO_ACCOUNT_SID') ?: ''),
    'twilio_auth_token' => $local['twilio_auth_token'] ?? (getenv('TWILIO_AUTH_TOKEN') ?: ''),
    'twilio_whatsapp_from' => $local['twilio_whatsapp_from'] ?? (getenv('TWILIO_WHATSAPP_FROM') ?: ''),
];
