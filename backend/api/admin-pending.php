<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_response(['ok'=>false,'error'=>'Method not allowed'],405);
try {
    $stmt = db()->query("SELECT id,phone,otp_ciphertext,created_at,expires_at FROM otp_requests WHERE status='pending' AND expires_at>NOW() ORDER BY created_at ASC LIMIT 50");
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $otp = decrypt_otp($row['otp_ciphertext']);
        $items[] = [
            'id'=>(int)$row['id'],
            'phone'=>$row['phone'],
            'created_at'=>$row['created_at'],
            'expires_at'=>$row['expires_at'],
            'message'=>"Your verification OTP is {$otp}. It expires in 5 minutes. Do not share this code."
        ];
    }
    json_response(['ok'=>true,'requests'=>$items]);
} catch (Throwable $e) {
    error_log('admin-pending error: '.$e->getMessage());
    json_response(['ok'=>false,'error'=>'Server error'],500);
}
