-- Per-order margin commission split. Run after marketplace_binary_sales_v1.sql.
USE `business_hub`;

ALTER TABLE order_items
  ADD COLUMN wholesale_unit_price DECIMAL(14,2) NULL AFTER unit_price;

ALTER TABLE order_commission_attributions
  ADD COLUMN wholesale_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER sale_amount,
  ADD COLUMN commissionable_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER wholesale_amount,
  ADD COLUMN personal_commission_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER commissionable_amount,
  ADD COLUMN admin_commission_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER personal_commission_amount,
  ADD COLUMN binary_pool_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER admin_commission_amount;

CREATE TABLE IF NOT EXISTS order_margin_commissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commission_reference VARCHAR(40) NOT NULL UNIQUE,
  order_id BIGINT UNSIGNED NOT NULL,
  order_item_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  commission_kind ENUM('personal','upline') NOT NULL,
  commission_level TINYINT UNSIGNED NOT NULL DEFAULT 0,
  eligible_sales_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  commissionable_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  commission_rate DECIMAL(8,4) NOT NULL,
  commission_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  commission_status ENUM('calculated','available','claim_processing','claimed','reversed','cancelled') NOT NULL DEFAULT 'available',
  recovery_required TINYINT(1) NOT NULL DEFAULT 0,
  settings_version INT UNSIGNED NOT NULL DEFAULT 1,
  calculated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  claimed_at DATETIME NULL,
  reversed_at DATETIME NULL,
  CONSTRAINT fk_margin_commission_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_margin_commission_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE,
  CONSTRAINT fk_margin_commission_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  UNIQUE KEY uq_margin_commission_order_recipient (order_item_id, customer_id, commission_kind, commission_level),
  INDEX idx_margin_commissions_customer_status (customer_id, commission_status),
  INDEX idx_margin_commissions_order (order_id, commission_status)
) ENGINE=InnoDB;

ALTER TABLE commission_claims
  MODIFY commission_type ENUM('personal','binary','sales_margin') NOT NULL;

INSERT IGNORE INTO binary_commission_settings (setting_key, setting_value, version, effective_from) VALUES
('order_margin_commissions_enabled', '1', 1, NOW()),
('order_margin_personal_rate', '15.0000', 1, NOW()),
('order_margin_admin_rate', '25.0000', 1, NOW()),
('order_margin_binary_rate', '60.0000', 1, NOW()),
('order_margin_upline_level_1', '50.0000', 1, NOW()),
('order_margin_upline_level_2', '30.0000', 1, NOW()),
('order_margin_upline_level_3', '20.0000', 1, NOW());
