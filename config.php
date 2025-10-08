<?php
define('APP_NAME', 'MinerHub');

// For live server setup
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
define('BASE_URL', $protocol . 'intel.lakeside.co.ke/');

define('REFERRAL_COMMISSION_RATE', 0.15);
define('MIN_WITHDRAWAL_AMOUNT', 250);
define('RENTAL_DURATION_DAYS', 20);

define('MPESA_NUMBER_KE', '254700111000');
define('CONTACT_WHATSAPP_NUMBER_DISPLAY', '+254712345678');
define('CONTACT_WHATSAPP_LINK_NUMBER', '254712345678');

// Daraja API Configuration
define('DARAJA_ENVIRONMENT', 'sandbox'); // Change to 'production' for live
define('DARAJA_CONSUMER_KEY', 'G5v7RhkRJeOiGL7klWJNgzstGaKs9Qy2'); // Updated sandbox consumer key
define('DARAJA_CONSUMER_SECRET', 'viM8ejHgtEmtPTXh'); // Updated sandbox consumer secret  
define('DARAJA_SHORTCODE', '174379'); // Sandbox shortcode, replace with your live shortcode
define('DARAJA_PASSKEY', 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919'); // Sandbox passkey

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}