-- Marketplace order attribution and safe binary-sale defaults.
-- Run after business_hub_database_v1.sql and binary_commission_module_v1.sql.

USE `business_hub`;

CREATE TABLE IF NOT EXISTS order_commission_attributions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_item_id BIGINT UNSIGNED NOT NULL UNIQUE,
  order_id BIGINT UNSIGNED NOT NULL,
  buyer_customer_id BIGINT UNSIGNED NOT NULL,
  vendor_id BIGINT UNSIGNED NOT NULL,
  referrer_customer_id BIGINT UNSIGNED NULL,
  sale_amount DECIMAL(14,2) NOT NULL,
  platform_commission_rate DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
  platform_commission_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  vendor_net_amount DECIMAL(14,2) NOT NULL,
  attribution_status ENUM('pending','eligible','returned','reversed') NOT NULL DEFAULT 'pending',
  eligible_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_order_attribution_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_attribution_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_attribution_buyer FOREIGN KEY (buyer_customer_id) REFERENCES users(id),
  CONSTRAINT fk_order_attribution_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id),
  CONSTRAINT fk_order_attribution_referrer FOREIGN KEY (referrer_customer_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_order_attribution_status (attribution_status,eligible_at),
  INDEX idx_order_attribution_buyer (buyer_customer_id,created_at),
  INDEX idx_order_attribution_vendor (vendor_id,created_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO binary_commission_settings (setting_key, setting_value, version, effective_from) VALUES
('binary_sales_enabled', '0', 1, NOW()),
('binary_sales_rate', '0.0000', 1, NOW()),
('platform_commission_rate', '0.0000', 1, NOW()),
('sales_return_window_hours', '12', 1, NOW()),
('personal_commission_enabled', '0', 1, NOW());
