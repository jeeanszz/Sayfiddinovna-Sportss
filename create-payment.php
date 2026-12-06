<?php
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['message' => 'Method tidak diizinkan.'], 405);

// Harga dan pilihan varian diverifikasi di server; nominal dari browser tidak dipercaya.
$catalog = [
  1=>['name'=>'JB 8 Composite Hockey Stick','price'=>2450000,'sizes'=>['36.5 in','37.5 in'],'colors'=>['Hitam','Biru']],
  2=>['name'=>'Osaka Mid bow wg field hockey stick','price'=>895000,'sizes'=>['36.5 in','37.5 in'],'colors'=>['Hitam','Hijau']],
  3=>['name'=>'TK 2.1 Control Bow Hockey Stick','price'=>675000,'sizes'=>['36.5 in','37.5 in'],'colors'=>['Biru','Merah']],
  4=>['name'=>'Outdoor hockey ball','price'=>85000,'sizes'=>['Standar'],'colors'=>['Oranye','Merah','Kuning']],
  5=>['name'=>'indoor hockey ball','price'=>125000,'sizes'=>['Standar'],'colors'=>['Oranye','Kuning']],
  6=>['name'=>'adidas hockey Shin Pads','price'=>1890000,'sizes'=>['S','M','L'],'colors'=>['Hitam','Putih']],
  7=>['name'=>'Osaka Pro bow gf indoor hockey stick','price'=>2250000,'sizes'=>['36.5 in','37.5 in'],'colors'=>['Hitam','Biru']],
  8=>['name'=>'Osaka Pro bow 10 indoor hockey stick','price'=>1650000,'sizes'=>['36.5 in','37.5 in'],'colors'=>['Hitam','Merah']],
  9=>['name'=>'Grays Penalty Corner Facemask','price'=>725000,'sizes'=>['Universal'],'colors'=>['Hitam']],
  10=>['name'=>'HOCKEY PENALTY CORNER - FACEMASK OOP','price'=>980000,'sizes'=>['Universal'],'colors'=>['Hitam']],
  11=>['name'=>'Osaka Indoor Hockey Glove | Iconic Black','price'=>1290000,'sizes'=>['S','M','L'],'colors'=>['Hitam']],
  12=>['name'=>'mouth guard triple safety','price'=>585000,'sizes'=>['Universal'],'colors'=>['Bening']],
  13=>['name'=>'mouth guard double safety','price'=>475000,'sizes'=>['Universal'],'colors'=>['Bening']],
  14=>['name'=>'Adidas Fabela X 2 LE Multicolour Hockey Shoes','price'=>3850000,'sizes'=>['EU 38','EU 39','EU 40','EU 41','EU 42'],'colors'=>['Multicolour']],
  15=>['name'=>'Mizuno Wave Gaia 3','price'=>1450000,'sizes'=>['EU 38','EU 39','EU 40','EU 41','EU 42'],'colors'=>['Hitam','Putih']],
  16=>['name'=>'adidas Chaosfury .40 LE Hockey Stick','price'=>4250000,'sizes'=>['36.5 in','37.5 in'],'colors'=>['Putih','Hitam']],
  17=>['name'=>'OBO Robo Hi-Rebound Goalkeeping Glove - left Hand','price'=>1790000,'sizes'=>['Tangan kiri'],'colors'=>['Putih','Hitam']],
  18=>['name'=>'OBO Robo Hi-Rebound Goalkeeping Glove - Right Hand','price'=>1950000,'sizes'=>['Tangan kanan'],'colors'=>['Putih','Hitam']],
  19=>['name'=>'Osaka Pro tour large hockey stick bag','price'=>1150000,'sizes'=>['Large'],'colors'=>['Hitam']],
  20=>['name'=>'Soft, Anti-Slip Chamois Grip Wrap for Field Hockey Sticks','price'=>145000,'sizes'=>['1 roll'],'colors'=>['Hitam','Putih']],
  21=>['name'=>'Sticker Coquette Hockey Players','price'=>25000,'sizes'=>['One size'],'colors'=>['Pink']],
];

try {
    $input = json_input();
    $customer = $input['customer'] ?? [];
    $name = trim((string)($customer['name'] ?? ''));
    $email = strtolower(trim((string)($customer['email'] ?? '')));
    $phone = trim((string)($customer['phone'] ?? ''));
    $address = trim((string)($customer['address'] ?? ''));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || $address === '') {
        json_response(['message' => 'Data nama, email, telepon, dan alamat wajib diisi dengan benar.'], 422);
    }
    $shippingMethod = (string)($input['shipping'] ?? 'Reguler');
    $shippingCosts = ['Reguler'=>20000, 'Express'=>45000, 'Ambil di toko'=>0];
    if (!isset($shippingCosts[$shippingMethod])) json_response(['message'=>'Metode pengiriman tidak valid.'], 422);
    $items = $input['items'] ?? [];
    if (!is_array($items) || count($items) < 1 || count($items) > 30) json_response(['message'=>'Keranjang kosong atau jumlah item tidak valid.'], 422);
    $normalized = []; $subtotal = 0;
    foreach ($items as $item) {
        $id = (int)($item['id'] ?? 0); $qty = (int)($item['qty'] ?? 0);
        $size = trim((string)($item['size'] ?? '')); $color = trim((string)($item['color'] ?? ''));
        if (!isset($catalog[$id]) || $qty < 1 || $qty > 20 || !in_array($size, $catalog[$id]['sizes'], true) || !in_array($color, $catalog[$id]['colors'], true)) {
            json_response(['message'=>'Produk, ukuran, warna, atau jumlah barang tidak valid.'], 422);
        }
        $line = $catalog[$id]['price'] * $qty; $subtotal += $line;
        $normalized[] = ['id'=>$id,'name'=>$catalog[$id]['name'],'price'=>$catalog[$id]['price'],'qty'=>$qty,'size'=>$size,'color'=>$color,'line_total'=>$line];
    }
    $promoCode = strtoupper(trim((string)($input['promo_code'] ?? '')));
    $discount = ($promoCode === 'HOCKEY10') ? (int)round($subtotal * 0.10) : 0;
    $shippingCost = $shippingCosts[$shippingMethod];
    $grossAmount = $subtotal - $discount + $shippingCost;
    if ($grossAmount < 1 || $grossAmount > 100000000) json_response(['message'=>'Total pembayaran tidak valid.'], 422);

    $method = (string)($input['payment_method'] ?? 'qris');
    $paymentMap = [
      'visa'=>['credit_card'],
      'bank'=>['bank_transfer'],
      'va'=>['permata_va','bca_va','bni_va','bri_va','cimb_va','danamon_va','bsi_va','other_va'],
      'qris'=>['gopay','other_qris']
    ];
    if (!isset($paymentMap[$method])) json_response(['message'=>'Metode pembayaran tidak valid.'], 422);

    $orderId = 'SS-' . date('ymdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $pdo = app_db();
    $insert = $pdo->prepare('INSERT INTO ss_orders (order_id,email,customer_name,phone,address,shipping_method,subtotal,discount_amount,shipping_amount,gross_amount,payment_method,payment_status,order_status,items_json,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,\'pending\',\'Menunggu pembayaran\',?,NOW(),NOW())');
    $insert->execute([$orderId,$email,$name,$phone,$address,$shippingMethod,$subtotal,$discount,$shippingCost,$grossAmount,$method,json_encode($normalized,JSON_UNESCAPED_UNICODE)]);

    $payload = [
      'transaction_details'=>['order_id'=>$orderId,'gross_amount'=>$grossAmount],
      'enabled_payments'=>$paymentMap[$method],
      'credit_card'=>['secure'=>true],
      'customer_details'=>['first_name'=>$name,'email'=>$email,'phone'=>$phone,'shipping_address'=>['first_name'=>$name,'email'=>$email,'phone'=>$phone,'address'=>$address,'country_code'=>'IDN']],
      'custom_field1'=>$method,
      'callbacks'=>['finish'=>((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http').'://'.$_SERVER['HTTP_HOST'].rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])),'/').'/payment-finish.html')]
    ];
    $snap = midtrans_request('/snap/v1/transactions', $payload);
    $update = $pdo->prepare('UPDATE ss_orders SET snap_token=?,updated_at=NOW() WHERE order_id=?');
    $update->execute([$snap['token'] ?? null,$orderId]);
    json_response(['token'=>$snap['token'] ?? null,'redirect_url'=>$snap['redirect_url'] ?? null,'order'=>['order_id'=>$orderId,'gross_amount'=>$grossAmount]], 201);
} catch (Throwable $e) {
    error_log('[Sayfiddinovna Midtrans create-payment] ' . $e->getMessage());
    json_response(['message'=>$e instanceof PDOException ? 'Database belum siap. Periksa konfigurasi database dan jalankan api/database.sql.' : $e->getMessage()], 500);
}
