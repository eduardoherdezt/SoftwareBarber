<?php
// Twilio Configuration

define('TWILIO_ACCOUNT_SID', getenv('TWILIO_ACCOUNT_SID') ?: '');
define('TWILIO_AUTH_TOKEN', getenv('TWILIO_AUTH_TOKEN') ?: '');
define('TWILIO_VERIFY_SERVICE_SID', getenv('TWILIO_VERIFY_SERVICE_SID') ?: '');
define('TWILIO_VERIFY_CHANNEL', getenv('TWILIO_VERIFY_CHANNEL') ?: 'sms');
define('TWILIO_VERIFY_API_URL', 'https://verify.twilio.com/v2');
define('TWILIO_PHONE_NUMBER', getenv('TWILIO_PHONE_NUMBER') ?: '');
define('TWILIO_WHATSAPP_NUMBER', getenv('TWILIO_WHATSAPP_NUMBER') ?: '');
define('TWILIO_API_URL', 'https://api.twilio.com');
?>

