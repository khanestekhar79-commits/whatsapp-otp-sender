<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok'=>false,'error'=>'Method not allowed'],405);
$data = read_json();
$id = filter_var($data['request_id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) json_response(['ok'=>false,'error'=>'Invalid request_id'],422);
try {
    $stmt = db()->prepare("UPDATE otp_requests SET status='sent', sent_at=NOW() WHERE id=? AND status='pending' AND expires_at > NOW()");
    $stmt->execute([$id]);
    if ($stmt->rowCount() !== 1) json_response(['ok'=>false,'error'=>'Request is no longer pending or has expired'],409);
    json_response(['ok'=>true]);
} catch (Throwable $e) {
    error_log('confirm-sent error: ' . $e->getMessage());
    json_response(['ok'=>false,'error'=>'Server error'],500);
}
