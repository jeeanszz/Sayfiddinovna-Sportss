<?php
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['message'=>'Method tidak diizinkan.'], 405);
try {
    $data = json_input();
    foreach (['order_id','status_code','gross_amount','signature_key','transaction_status'] as $field) {
        if (!isset($data[$field])) json_response(['message'=>'Payload notifikasi tidak lengkap.'], 400);
    }
    $expected = hash('sha512', (string)$data['order_id'] . (string)$data['status_code'] . (string)$data['gross_amount'] . MIDTRANS_SERVER_KEY);
    if (!hash_equals($expected, (string)$data['signature_key'])) json_response(['message'=>'Signature tidak valid.'], 403);
    $pdo = app_db();
    $stmt = $pdo->prepare('SELECT gross_amount,payment_status FROM ss_orders WHERE order_id=? LIMIT 1');
    $stmt->execute([(string)$data['order_id']]);
    $order = $stmt->fetch();
    if (!$order) json_response(['message'=>'Pesanan tidak ditemukan.'], 404);
    if ((int)$order['gross_amount'] !== (int)round((float)$data['gross_amount'])) json_response(['message'=>'Nominal transaksi tidak cocok.'], 422);
    $transaction = (string)$data['transaction_status'];
    $fraud = strtolower((string)($data['fraud_status'] ?? 'accept'));
    $paid = ($transaction === 'settlement') || ($transaction === 'capture' && $fraud === 'accept');
    $paymentStatus = $paid ? 'paid' : (in_array($transaction,['pending','authorize'],true) ? 'pending' : (in_array($transaction,['expire','cancel','deny','failure'],true) ? $transaction : 'pending'));
    $orderStatus = $paid ? 'Pembayaran berhasil' : ($paymentStatus === 'pending' ? 'Menunggu pembayaran' : 'Pembayaran ' . $paymentStatus);
    // Jangan menurunkan status paid akibat notifikasi pending yang terlambat.
    if ($order['payment_status'] !== 'paid' || $paid) {
        $upd = $pdo->prepare('UPDATE ss_orders SET payment_status=?,order_status=?,midtrans_transaction_id=?,payment_type=?,updated_at=NOW() WHERE order_id=?');
        $upd->execute([$paymentStatus,$orderStatus,(string)($data['transaction_id'] ?? ''),(string)($data['payment_type'] ?? ''),(string)$data['order_id']]);
    }
    json_response(['received'=>true]);
} catch (Throwable $e) {
    error_log('[Sayfiddinovna Midtrans notification] ' . $e->getMessage());
    json_response(['message'=>'Gagal memproses notifikasi.'], 500);
}
