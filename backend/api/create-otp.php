<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok'=>false,'error'=>'Method not allowed'],405);
$data = read_json();
$phone = normalize_phone($data['phone'] ?? null);
if (!$phone) json_response(['ok'=>false,'error'=>'Use international format, e.g. +919876543210'],422);
try {
    $pdo = db();
    $q = $pdo->prepare("SELECT COUNT(*) FROM otp_requests WHERE phone=? AND created_at >= (NOW() - INTERVAL 15 MINUTE)");
    $q->execute([$phone]);
    if ((int)$q->fetchColumn() >= 3) json_response(['ok'=>false,'error'=>'Too many OTP requests. Try later.'],429);

    $otp = (string)random_int(100000,999999);
    $hash = password_hash($otp, PASSWORD_DEFAULT);
    $encrypted = encrypt_otp($otp);
    $expires = (new DateTimeImmutable())->modify('+' . OTP_TTL_MINUTES . ' minutes')->format('Y-m-d H:i:s');

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE otp_requests SET status='cancelled' WHERE phone=? AND status='pending'")->execute([$phone]);
    $stmt = $pdo->prepare("INSERT INTO otp_requests (phone,otp_hash,otp_ciphertext,expires_at,request_ip) VALUES (?,?,?,?,?)");
    $stmt->execute([$phone,$hash,$encrypted,$expires,$_SERVER['REMOTE_ADDR'] ?? null]);
    $id = (int)$pdo->lastInsertId();
    $pdo->commit();
    json_response(['ok'=>true,'request_id'=>$id,'message'=>'OTP request queued.']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('create-otp error: '.$e->getMessage());
    json_response(['ok'=>false,'error'=>'Server error'],500);
}
