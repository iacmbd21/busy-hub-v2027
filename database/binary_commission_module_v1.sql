-- ============================================================
-- BUSY HUB: Binary Network, Commission, Wallet & Withdrawals
-- MySQL 8+ | InnoDB | utf8mb4
-- Run after business_hub_database_v1.sql
-- ============================================================

USE `business_hub`;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. BINARY CUSTOMER NETWORK
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS binary_customers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL UNIQUE,
  parent_customer_id BIGINT UNSIGNED NULL,
  placement_position ENUM('left','right') NULL,
  left_customer_id BIGINT UNSIGNED NULL,
  right_customer_id BIGINT UNSIGNED NULL,
  referral_code VARCHAR(40) NOT NULL UNIQUE,
  account_status ENUM('pending','active','inactive','suspended','blocked') NOT NULL DEFAULT 'pending',
  verification_status ENUM('unverified','verified','rejected') NOT NULL DEFAULT 'unverified',
  placement_locked TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_binary_customers_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_binary_customers_parent FOREIGN KEY (parent_customer_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_binary_customers_left FOREIGN KEY (left_customer_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_binary_customers_right FOREIGN KEY (right_customer_id) REFERENCES users(id) ON DELETE SET NULL,
  UNIQUE KEY uq_binary_parent_left (parent_customer_id, left_customer_id),
  UNIQUE KEY uq_binary_parent_right (parent_customer_id, right_customer_id),
  INDEX idx_binary_parent_position (parent_customer_id, placement_position),
  INDEX idx_binary_status (account_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS binary_placement_audit (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  old_parent_customer_id BIGINT UNSIGNED NULL,
  new_parent_customer_id BIGINT UNSIGNED NULL,
  old_placement_position ENUM('left','right') NULL,
  new_placement_position ENUM('left','right') NULL,
  reason TEXT NOT NULL,
  changed_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_binary_placement_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_binary_placement_changer FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. SALES VOLUME & CARRY FORWARD
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS binary_sales_volume (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  source_customer_id BIGINT UNSIGNED NOT NULL,
  order_id BIGINT UNSIGNED NOT NULL,
  binary_leg ENUM('left','right') NOT NULL,
  eligible_sales_amount DECIMAL(14,2) NOT NULL,
  transaction_type ENUM('sale','reversal','adjustment') NOT NULL DEFAULT 'sale',
  eligibility_status ENUM('pending','eligible','processed','reversed','excluded') NOT NULL DEFAULT 'eligible',
  processed_at DATETIME NULL,
  calculation_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_binary_volume_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_binary_volume_source FOREIGN KEY (source_customer_id) REFERENCES users(id),
  CONSTRAINT fk_binary_volume_order FOREIGN KEY (order_id) REFERENCES orders(id),
  UNIQUE KEY uq_binary_volume_once (customer_id, order_id, binary_leg, transaction_type),
  INDEX idx_binary_volume_process (customer_id, eligibility_status, processed_at),
  INDEX idx_binary_volume_leg (customer_id, binary_leg, eligibility_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS binary_volume_balances (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL UNIQUE,
  left_carry_forward DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  right_carry_forward DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  left_total_volume DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  right_total_volume DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  total_matched_volume DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  last_calculation_id BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_binary_balances_customer FOREIGN KEY (customer_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS binary_volume_ledger (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  calculation_id BIGINT UNSIGNED NULL,
  left_before DECIMAL(14,2) NOT NULL,
  right_before DECIMAL(14,2) NOT NULL,
  left_new_sales DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  right_new_sales DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  matched_volume DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  left_after DECIMAL(14,2) NOT NULL,
  right_after DECIMAL(14,2) NOT NULL,
  entry_type ENUM('calculation','admin_adjustment','expiry') NOT NULL DEFAULT 'calculation',
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_binary_ledger_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  INDEX idx_binary_ledger_customer_date (customer_id, created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. COMMISSIONS
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS binary_commissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commission_reference VARCHAR(40) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  calculation_period DATE NOT NULL,
  left_previous_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  right_previous_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  left_new_sales DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  right_new_sales DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  left_available_volume DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  right_available_volume DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  matched_volume DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  commission_rate DECIMAL(8,4) NOT NULL,
  commission_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  left_remaining_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  right_remaining_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  commission_status ENUM('calculated','available','claim_processing','claimed','reversed','cancelled') NOT NULL DEFAULT 'available',
  settings_version INT UNSIGNED NOT NULL DEFAULT 1,
  calculated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  claimed_at DATETIME NULL,
  CONSTRAINT fk_binary_commissions_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  INDEX idx_binary_commissions_customer_status (customer_id, commission_status),
  INDEX idx_binary_commissions_period (calculation_period)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS personal_commissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commission_reference VARCHAR(40) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  order_id BIGINT UNSIGNED NULL,
  calculation_period DATE NOT NULL,
  eligible_sales_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  sales_target DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  commissionable_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  commission_rate DECIMAL(8,4) NOT NULL,
  commission_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  commission_status ENUM('calculated','available','claim_processing','claimed','reversed','cancelled') NOT NULL DEFAULT 'available',
  settings_version INT UNSIGNED NOT NULL DEFAULT 1,
  calculated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  claimed_at DATETIME NULL,
  CONSTRAINT fk_personal_commissions_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_personal_commissions_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
  UNIQUE KEY uq_personal_commission_order (customer_id, order_id),
  INDEX idx_personal_commissions_status (customer_id, commission_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commission_claims (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  claim_reference VARCHAR(40) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  commission_type ENUM('personal','binary') NOT NULL,
  commission_id BIGINT UNSIGNED NOT NULL,
  claimed_amount DECIMAL(14,2) NOT NULL,
  claim_status ENUM('processing','completed','failed','reversed') NOT NULL DEFAULT 'processing',
  wallet_transaction_id BIGINT UNSIGNED NULL,
  claimed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_commission_claims_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  UNIQUE KEY uq_commission_claim_once (commission_type, commission_id),
  INDEX idx_commission_claims_customer (customer_id, claimed_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commission_adjustments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  source_type ENUM('binary_commission','personal_commission','binary_volume','wallet') NOT NULL,
  source_id BIGINT UNSIGNED NOT NULL,
  adjustment_type ENUM('reversal','credit','debit','carry_forward_set') NOT NULL,
  adjustment_amount DECIMAL(14,2) NOT NULL,
  reason TEXT NOT NULL,
  approved_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_commission_adj_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_commission_adj_approver FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. CUSTOMER WALLET (separate from vendor_wallets)
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS customer_wallets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL UNIQUE,
  available_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  reserved_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  total_credited DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  total_withdrawn DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  total_reversed DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  last_transaction_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_customer_wallets_customer FOREIGN KEY (customer_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_wallet_transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaction_reference VARCHAR(40) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  transaction_type ENUM(
    'personal_commission_credit',
    'binary_commission_credit',
    'withdrawal_reservation',
    'withdrawal_payment_debit',
    'withdrawal_release',
    'commission_reversal',
    'admin_adjustment',
    'refund_adjustment'
  ) NOT NULL,
  credit_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  debit_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  balance_before DECIMAL(14,2) NOT NULL,
  balance_after DECIMAL(14,2) NOT NULL,
  reserved_before DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  reserved_after DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  source_type VARCHAR(60) NULL,
  source_id BIGINT UNSIGNED NULL,
  description VARCHAR(255) NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cwt_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_cwt_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_cwt_customer_date (customer_id, created_at),
  INDEX idx_cwt_source (source_type, source_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. WITHDRAWALS
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS withdrawal_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  withdrawal_reference VARCHAR(40) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  requested_amount DECIMAL(14,2) NOT NULL,
  fee_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  net_amount DECIMAL(14,2) NOT NULL,
  payment_method ENUM('bkash','nagad','bank_transfer','other') NOT NULL,
  payment_account VARCHAR(120) NOT NULL,
  bank_information TEXT NULL,
  reserved_amount DECIMAL(14,2) NOT NULL,
  withdrawal_status ENUM('requested','under_review','approved','processing','paid','rejected','failed','cancelled') NOT NULL DEFAULT 'requested',
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  admin_remarks TEXT NULL,
  CONSTRAINT fk_withdrawal_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_withdrawal_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_withdrawal_status (withdrawal_status, requested_at),
  INDEX idx_withdrawal_customer (customer_id, requested_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS withdrawal_payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  withdrawal_id BIGINT UNSIGNED NOT NULL,
  payment_reference VARCHAR(80) NOT NULL,
  payment_method ENUM('bkash','nagad','bank_transfer','other') NOT NULL,
  paid_amount DECIMAL(14,2) NOT NULL,
  payment_status ENUM('processing','success','failed') NOT NULL DEFAULT 'processing',
  transaction_number VARCHAR(120) NULL,
  processed_by BIGINT UNSIGNED NOT NULL,
  processed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  remarks TEXT NULL,
  CONSTRAINT fk_withdrawal_payments_request FOREIGN KEY (withdrawal_id) REFERENCES withdrawal_requests(id),
  CONSTRAINT fk_withdrawal_payments_processor FOREIGN KEY (processed_by) REFERENCES users(id),
  UNIQUE KEY uq_withdrawal_payment_ref (payment_reference),
  INDEX idx_withdrawal_payments_request (withdrawal_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. VERSIONED COMMISSION SETTINGS
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS binary_commission_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(100) NOT NULL,
  setting_value TEXT NOT NULL,
  effective_from DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  effective_to DATETIME NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_binary_setting_version (setting_key, version),
  INDEX idx_binary_setting_active (setting_key, effective_from, effective_to),
  CONSTRAINT fk_binary_settings_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS binary_notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  notification_type VARCHAR(80) NOT NULL,
  title VARCHAR(190) NOT NULL,
  message TEXT NOT NULL,
  related_type VARCHAR(60) NULL,
  related_id BIGINT UNSIGNED NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_binary_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_binary_notifications_user (user_id, is_read, created_at)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- Seed configurable policies (Section 19 defaults)
INSERT INTO binary_commission_settings (setting_key, setting_value, version, effective_from) VALUES
('personal_commission_rate', '5.0000', 1, NOW()),
('personal_sales_target', '100000.00', 1, NOW()),
('personal_commission_mode', 'above_target', 1, NOW()),
('binary_commission_rate', '5.0000', 1, NOW()),
('include_personal_sales_in_binary', '0', 1, NOW()),
('binary_requires_personal_eligibility', '0', 1, NOW()),
('sales_recognition', 'payment_confirmed', 1, NOW()),
('claim_holding_hours', '0', 1, NOW()),
('carry_forward_expiry_days', '0', 1, NOW()),
('min_withdrawal_amount', '500.00', 1, NOW()),
('max_withdrawal_amount', '100000.00', 1, NOW()),
('withdrawal_fee_percent', '0', 1, NOW()),
('withdrawal_fee_fixed', '0', 1, NOW()),
('calculation_frequency', 'daily', 1, NOW()),
('auto_activate_on_register', '1', 1, NOW())
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- Optional system settings mirrors for quick admin reads
INSERT INTO system_settings (setting_group, setting_key, setting_value, value_type, is_public) VALUES
('binary', 'binary_module_enabled', '1', 'boolean', 0),
('binary', 'binary_default_rate', '5.00', 'decimal', 0)
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
