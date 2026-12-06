CREATE DATABASE IF NOT EXISTS sayfiddinovna_sport CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sayfiddinovna_sport;

CREATE TABLE IF NOT EXISTS ss_orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id VARCHAR(40) NOT NULL,
  email VARCHAR(190) NOT NULL,
  customer_name VARCHAR(190) NOT NULL,
  phone VARCHAR(40) NOT NULL,
  address TEXT NOT NULL,
  shipping_method VARCHAR(40) NOT NULL,
  subtotal BIGINT UNSIGNED NOT NULL,
  discount_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  shipping_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  gross_amount BIGINT UNSIGNED NOT NULL,
  payment_method VARCHAR(30) NOT NULL,
  payment_status VARCHAR(30) NOT NULL DEFAULT 'pending',
  order_status VARCHAR(80) NOT NULL DEFAULT 'Menunggu pembayaran',
  midtrans_transaction_id VARCHAR(100) NULL,
  payment_type VARCHAR(60) NULL,
  snap_token VARCHAR(100) NULL,
  items_json LONGTEXT NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ss_orders_order_id (order_id),
  KEY idx_ss_orders_email (email),
  KEY idx_ss_orders_payment_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
