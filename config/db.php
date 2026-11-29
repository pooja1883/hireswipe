<?php
/**
 * Centralised PDO MySQL Configuration & Connection for HireSwipe
 */
define('HS_DB_HOST', getenv('HS_DB_HOST') ?: '127.0.0.1');
define('HS_DB_PORT', getenv('HS_DB_PORT') ?: '3306');
define('HS_DB_NAME', getenv('HS_DB_NAME') ?: 'hireswipe');
define('HS_DB_USER', getenv('HS_DB_USER') ?: 'root');
define('HS_DB_PASS', getenv('HS_DB_PASS') !== false ? (string)getenv('HS_DB_PASS') : '');
define('HS_DB_CHARSET', 'utf8mb4');
define('HS_DEV_FIXED_OTP', getenv('HS_DEV_FIXED_OTP') ?: '123456');

// SMS Gateway Configuration for Mobile OTP Login ('twilio' | 'fast2sms' | 'msg91')
define('HS_SMS_PROVIDER', getenv('HS_SMS_PROVIDER') ?: '');
define('HS_TWILIO_SID', getenv('HS_TWILIO_SID') ?: '');
define('HS_TWILIO_TOKEN', getenv('HS_TWILIO_TOKEN') ?: '');
define('HS_TWILIO_FROM', getenv('HS_TWILIO_FROM') ?: '');
define('HS_FAST2SMS_API_KEY', getenv('HS_FAST2SMS_API_KEY') ?: '');
define('HS_MSG91_AUTHKEY', getenv('HS_MSG91_AUTHKEY') ?: '');
define('HS_MSG91_TEMPLATE_ID', getenv('HS_MSG91_TEMPLATE_ID') ?: '');


function hs_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        HS_DB_HOST,
        HS_DB_PORT,
        HS_DB_NAME,
        HS_DB_CHARSET
    );

    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, HS_DB_USER, HS_DB_PASS, $opts);
        return $pdo;
    } catch (PDOException $e) {
        error_log('HireSwipe PDO connection error: ' . $e->getMessage());
        throw new RuntimeException('Unable to connect to MySQL database "' . HS_DB_NAME . '". Please start MySQL in XAMPP and import database/hireswipe.sql.', 0, $e);
    }
}
