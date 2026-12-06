<?php
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['message'=>'Method tidak diizinkan.'], 405);
try {
    $input = json_input(); $orderId = trim((string)($input['order_id'] ?? '')); $email = strtolower(trim((string)($input['email'] ?? '')));
    if ($orderId === '' || !filter_var($email,FILTER_VALIDATE_EMAIL)) json_response(['message'=>'Nomor pesanan dan email wajib diisi.'], 422);
    $pdo = app_db(); $stmt = $pdo->prepare('SELECT * FROM ss_orders WHERE order_id=? AND email=? LIMIT 1');
    $stmt->execute([$orderId,$email]); $order = $stmt->fetch();
    if (!$order) json_response(['message'=>'Pesanan tidak ditemukan.'], 404);
    if ($order['payment_status'] !== 'paid') {
        $status = midtrans_request('/v2/' . rawurlencode($orderId) . '/status');
        if (isset($status['gross_amount']) && (int)round((float)$status['gross_amount']) !== (int)$order['gross_amount']) json_response(['message'=>'Nominal status transaksi tidak cocok.'], 422);
        $transaction = (string)($status['transaction_status'] ?? 'pending');
        $fraud = strtolower((string)($status['fraud_status'] ?? 'accept'));
        $paid = ($transaction === 'settlement') || ($transaction === 'capture' && $fraud === 'accept');
        $paymentStatus = $paid ? 'paid' : (in_array($transaction,['expire','cancel','deny','failure'],true) ? $transaction : 'pending');
        $orderStatus = $paid ? 'Pembayaran berhasil' : ($paymentStatus === 'pending' ? 'Menunggu pembayaran' : 'Pembayaran ' . $paymentStatus);
        $upd = $pdo->prepare('UPDATE ss_orders SET payment_status=?,order_status=?,midtrans_transaction_id=?,payment_type=?,updated_at=NOW() WHERE order_id=?');
        $upd->execute([$paymentStatus,$orderStatus,(string)($status['transaction_id'] ?? ''),(string)($status['payment_type'] ?? ''),$orderId]);
        $order['payment_status']=$paymentStatus; $order['order_status']=$orderStatus;
    }
    json_response(['order'=>['order_id'=>$orderId,'payment_status'=>$order['payment_status'],'order_status'=>$order['order_status'],'gross_amount'=>(int)$order['gross_amount']]]);
} catch (Throwable $e) {
    error_log('[Sayfiddinovna Midtrans status] ' . $e->getMessage());
    json_response(['message'=>'Status belum dapat diperiksa. Pastikan konfigurasi Midtrans dan database benar.'], 500);
}
