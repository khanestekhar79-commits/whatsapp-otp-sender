<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok'=>false,'error'=>'Method not allowed'],405);
$data = read_json();
$phone = normalize_phone($data['phone'] ?? null);
$otp = $data['otp'] ?? '';
if (!$phone || !is_string($otp) || !preg_match('/^[0-9]{6}$/', $otp)) {
    json_response(['ok'=>false,'error'=>'Invalid phone or OTP'],422);
}
try {
    $pdo = db();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT id, otp_hash, attempts FROM otp_requests WHERE phone=? AND status='sent' AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1 FOR UPDATE");
    $stmt->execute([$phone]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['attempts'] >= OTP_MAX_ATTEMPTS) {
        $pdo->commit();
        json_response(['ok'=>false,'error'=>'OTP invalid or expired'],400);
    }
    if (!password_verify($otp, $row['otp_hash'])) {
        $pdo->prepare("UPDATE otp_requests SET attempts=attempts+1 WHERE id=?")->execute([$row['id']]);
        $pdo->commit();
        json_response(['ok'=>false,'error'=>'OTP invalid or expired'],400);
    }
    $pdo->prepare("UPDATE otp_requests SET status='verified', verified_at=NOW() WHERE id=?")->execute([$row['id']]);
    $pdo->commit();
    json_response(['ok'=>true,'message'=>'OTP verified']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('verify-otp error: ' . $e->getMessage());
    json_response(['ok'=>false,'error'=>'Server error'],500);
}
