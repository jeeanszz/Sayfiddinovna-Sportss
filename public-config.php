<?php
require __DIR__ . '/config.php';
if (MIDTRANS_CLIENT_KEY === 'YOUR_MIDTRANS_CLIENT_KEY' || str_starts_with(MIDTRANS_CLIENT_KEY, 'ISI_')) {
    json_response(['message' => 'Client Key Midtrans belum diatur.'], 503);
}
json_response(['clientKey' => MIDTRANS_CLIENT_KEY, 'isProduction' => (bool) MIDTRANS_IS_PRODUCTION]);
