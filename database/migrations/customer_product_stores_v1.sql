ALTER TABLE cart_items
  ADD COLUMN sales_referrer_customer_id BIGINT UNSIGNED NULL AFTER unit_price,
  ADD CONSTRAINT fk_cart_item_sales_referrer FOREIGN KEY (sales_referrer_customer_id)
    REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE order_commission_attributions
  ADD COLUMN sales_referrer_customer_id BIGINT UNSIGNED NULL AFTER sale_amount,
  ADD CONSTRAINT fk_order_attribution_sales_referrer FOREIGN KEY (sales_referrer_customer_id)
    REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE binary_sales_volume
  DROP INDEX uq_binary_volume_once,
  ADD UNIQUE KEY uq_binary_volume_source_once
    (customer_id,source_customer_id,order_id,binary_leg,transaction_type);

CREATE TABLE IF NOT EXISTS customer_product_stores (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  store_code VARCHAR(24) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_customer_store_owner FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_customer_store_owner (customer_id),
  UNIQUE KEY uq_customer_store_code (store_code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_product_store_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  store_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_customer_store_item_store FOREIGN KEY (store_id)
    REFERENCES customer_product_stores(id) ON DELETE CASCADE,
  CONSTRAINT fk_customer_store_item_product FOREIGN KEY (product_id)
    REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_customer_store_product (store_id,product_id),
  INDEX idx_customer_store_items_product (product_id)
) ENGINE=InnoDB;
