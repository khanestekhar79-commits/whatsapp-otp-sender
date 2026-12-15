<?php
declare(strict_types=1);

// Copy to config.php and fill in your Hostinger database details.
const DB_HOST = 'localhost';
const DB_NAME = 'your_database_name';
const DB_USER = 'your_database_user';
const DB_PASS = 'your_database_password';
const ADMIN_API_TOKEN = 'REPLACE_WITH_A_LONG_RANDOM_SECRET_TOKEN';
// Exactly 64 hexadecimal characters (32 bytes). Keep this secret and back it up.
const OTP_ENCRYPTION_KEY_HEX = 'REPLACE_WITH_64_HEX_CHARACTERS';
const OTP_TTL_MINUTES = 5;
const OTP_MAX_ATTEMPTS = 5;

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
    return $pdo;
}
function json_response(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}
function read_json(): array {
    $data = json_decode(file_get_contents('php://input') ?: '{}', true);
    return is_array($data) ? $data : [];
}
function require_admin(): void {
    $provided = $_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '';
    if (!is_string($provided) || !hash_equals(ADMIN_API_TOKEN, $provided)) {
        json_response(['ok'=>false,'error'=>'Unauthorized'],401);
    }
}
function normalize_phone(mixed $phone): ?string {
    if (!is_string($phone)) return null;
    $phone = preg_replace('/[\s().-]+/', '', trim($phone));
    return is_string($phone) && preg_match('/^\+[1-9][0-9]{7,14}$/', $phone) ? $phone : null;
}
function encryption_key(): string {
    $key = hex2bin(OTP_ENCRYPTION_KEY_HEX);
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('OTP_ENCRYPTION_KEY_HEX must be 64 hex characters.');
    }
    return $key;
}
function encrypt_otp(string $otp): string {
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($otp, 'aes-256-gcm', encryption_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) throw new RuntimeException('OTP encryption failed');
    return base64_encode($iv . $tag . $cipher);
}
function decrypt_otp(string $payload): string {
    $raw = base64_decode($payload, true);
    if ($raw === false || strlen($raw) < 29) throw new RuntimeException('Invalid encrypted OTP');
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', encryption_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($plain === false) throw new RuntimeException('OTP decryption failed');
    return $plain;
}
