-- ============================================================
-- BUSINESS HUB: MULTI-VENDOR E-COMMERCE MARKETPLACE
-- Database: business_hub
-- Version: 1.0 | MySQL 8.0+ | InnoDB | utf8mb4
-- Generated from Business Hub SRS
-- ============================================================

CREATE DATABASE IF NOT EXISTS `business_hub`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `business_hub`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. IDENTITY, AUTHENTICATION, ROLES AND PERMISSIONS
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_type ENUM('system_admin','admin','vendor','customer','affiliate') NOT NULL DEFAULT 'customer',
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NULL UNIQUE,
  mobile VARCHAR(30) NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  profile_photo VARCHAR(255) NULL,
  status ENUM('pending','active','inactive','suspended','blocked') NOT NULL DEFAULT 'pending',
  email_verified_at DATETIME NULL,
  mobile_verified_at DATETIME NULL,
  last_login_at DATETIME NULL,
  last_login_ip VARCHAR(45) NULL,
  password_changed_at DATETIME NULL,
  remember_token VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  INDEX idx_users_type_status (user_type,status),
  INDEX idx_users_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  slug VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  is_system_role TINYINT(1) NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_name VARCHAR(100) NOT NULL,
  permission_name VARCHAR(120) NOT NULL,
  permission_key VARCHAR(160) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_permission_module_name (module_name,permission_name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_roles (
  user_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  assigned_by BIGINT UNSIGNED NULL,
  assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id,role_id),
  CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_roles_assigner FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (role_id,permission_id),
  CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_addresses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  address_type ENUM('home','office','billing','shipping','other') NOT NULL DEFAULT 'home',
  recipient_name VARCHAR(150) NOT NULL,
  mobile VARCHAR(30) NOT NULL,
  address_line1 VARCHAR(255) NOT NULL,
  address_line2 VARCHAR(255) NULL,
  area VARCHAR(120) NULL,
  city VARCHAR(120) NOT NULL,
  district VARCHAR(120) NULL,
  state VARCHAR(120) NULL,
  postal_code VARCHAR(30) NULL,
  country VARCHAR(100) NOT NULL DEFAULT 'Bangladesh',
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_user_addresses_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user_address_default (user_id,is_default)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. VENDORS AND STORES
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS vendors (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  vendor_code VARCHAR(40) NOT NULL UNIQUE,
  business_name VARCHAR(190) NOT NULL,
  business_type VARCHAR(100) NULL,
  contact_person VARCHAR(150) NULL,
  registration_number VARCHAR(100) NULL,
  tax_number VARCHAR(100) NULL,
  identity_document VARCHAR(255) NULL,
  business_document VARCHAR(255) NULL,
  verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  verification_note TEXT NULL,
  verified_by BIGINT UNSIGNED NULL,
  verified_at DATETIME NULL,
  status ENUM('pending','active','inactive','suspended','rejected') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_vendors_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_vendors_verified_by FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_vendors_status (status,verification_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vendor_stores (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vendor_id BIGINT UNSIGNED NOT NULL UNIQUE,
  store_name VARCHAR(190) NOT NULL,
  store_slug VARCHAR(220) NOT NULL UNIQUE,
  logo VARCHAR(255) NULL,
  banner VARCHAR(255) NULL,
  description TEXT NULL,
  support_email VARCHAR(190) NULL,
  support_mobile VARCHAR(30) NULL,
  address TEXT NULL,
  return_policy TEXT NULL,
  shipping_policy TEXT NULL,
  store_status ENUM('pending','active','inactive','suspended') NOT NULL DEFAULT 'pending',
  approved_by BIGINT UNSIGNED NULL,
  approved_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_vendor_stores_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
  CONSTRAINT fk_vendor_stores_approver FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. CATEGORIES, PRODUCT TYPES AND PRODUCTS
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parent_id BIGINT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  description TEXT NULL,
  image VARCHAR(255) NULL,
  icon VARCHAR(100) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
  INDEX idx_categories_parent_status (parent_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_types (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  slug VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  slug VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  requires_offer_dates TINYINT(1) NOT NULL DEFAULT 0,
  requires_discount_price TINYINT(1) NOT NULL DEFAULT 0,
  requires_wholesale_rules TINYINT(1) NOT NULL DEFAULT 0,
  requires_affiliate_rules TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vendor_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  subcategory_id BIGINT UNSIGNED NULL,
  product_type_id BIGINT UNSIGNED NOT NULL,
  product_category_id BIGINT UNSIGNED NOT NULL,
  sku VARCHAR(100) NOT NULL,
  barcode VARCHAR(100) NULL,
  name VARCHAR(220) NOT NULL,
  slug VARCHAR(250) NOT NULL UNIQUE,
  short_description VARCHAR(500) NULL,
  description LONGTEXT NULL,
  brand VARCHAR(150) NULL,
  condition_details TEXT NULL,
  product_age VARCHAR(100) NULL,
  warranty_info VARCHAR(255) NULL,
  return_allowed TINYINT(1) NOT NULL DEFAULT 1,
  tax_rate DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
  weight DECIMAL(12,3) NULL,
  weight_unit VARCHAR(20) NULL,
  status ENUM('draft','pending','approved','active','rejected','inactive','suspended','out_of_stock') NOT NULL DEFAULT 'draft',
  rejection_reason TEXT NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  UNIQUE KEY uq_vendor_sku (vendor_id,sku),
  CONSTRAINT fk_products_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id),
  CONSTRAINT fk_products_subcategory FOREIGN KEY (subcategory_id) REFERENCES categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_products_type FOREIGN KEY (product_type_id) REFERENCES product_types(id),
  CONSTRAINT fk_products_commercial_category FOREIGN KEY (product_category_id) REFERENCES product_categories(id),
  INDEX idx_products_vendor_status (vendor_id,status),
  INDEX idx_products_category_status (category_id,status),
  INDEX idx_products_type_category (product_type_id,product_category_id),
  FULLTEXT KEY ft_products_search (name,short_description,description,brand)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_images (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  alt_text VARCHAR(190) NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_product_images_product (product_id,is_primary,sort_order)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_variants (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  variant_sku VARCHAR(100) NULL,
  variant_name VARCHAR(150) NOT NULL,
  attributes_json JSON NULL,
  price_adjustment DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  stock_quantity INT NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_variants_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_product_variants_product (product_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_attributes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id BIGINT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  attribute_type ENUM('text','number','select','multiselect','boolean') NOT NULL DEFAULT 'text',
  options_json JSON NULL,
  is_required TINYINT(1) NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_product_attributes_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  INDEX idx_product_attributes_category (category_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_attribute_values (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  attribute_id BIGINT UNSIGNED NOT NULL,
  attribute_value TEXT NULL,
  UNIQUE KEY uq_product_attribute (product_id,attribute_id),
  CONSTRAINT fk_product_attribute_values_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_product_attribute_values_attribute FOREIGN KEY (attribute_id) REFERENCES product_attributes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_prices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'BDT',
  regular_price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  selling_price DECIMAL(14,2) NOT NULL,
  discount_price DECIMAL(14,2) NULL,
  wholesale_price DECIMAL(14,2) NULL,
  minimum_order_quantity INT NOT NULL DEFAULT 1,
  maximum_order_quantity INT NULL,
  offer_start_at DATETIME NULL,
  offer_end_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_prices_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_product_prices_product (product_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wholesale_price_tiers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  min_quantity INT NOT NULL,
  max_quantity INT NULL,
  unit_price DECIMAL(14,2) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wholesale_tiers_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_wholesale_tiers_product_qty (product_id,min_quantity)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_stock (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL UNIQUE,
  quantity INT NOT NULL DEFAULT 0,
  reserved_quantity INT NOT NULL DEFAULT 0,
  low_stock_threshold INT NOT NULL DEFAULT 5,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_stock_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  variant_id BIGINT UNSIGNED NULL,
  movement_type ENUM('opening','purchase','sale','return','adjustment_in','adjustment_out','cancellation') NOT NULL,
  quantity INT NOT NULL,
  reference_type VARCHAR(50) NULL,
  reference_id BIGINT UNSIGNED NULL,
  note VARCHAR(500) NULL,
  performed_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_stock_movements_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_stock_movements_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
  CONSTRAINT fk_stock_movements_user FOREIGN KEY (performed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_stock_movements_product_date (product_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_approvals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  action ENUM('submitted','approved','rejected','suspended','reactivated') NOT NULL,
  reason TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_approvals_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_product_approvals_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_product_approvals_product_date (product_id,created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. CART, WISHLIST, COUPONS AND PROMOTIONS
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS carts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  status ENUM('active','converted','abandoned') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_carts_user_status (user_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  variant_id BIGINT UNSIGNED NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(14,2) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_cart_items_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
  INDEX idx_cart_items_cart (cart_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wishlists (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL DEFAULT 'My Wishlist',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wishlists_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_wishlists_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wishlist_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wishlist_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_wishlist_product (wishlist_id,product_id),
  CONSTRAINT fk_wishlist_items_wishlist FOREIGN KEY (wishlist_id) REFERENCES wishlists(id) ON DELETE CASCADE,
  CONSTRAINT fk_wishlist_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS coupons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  discount_type ENUM('percentage','fixed') NOT NULL,
  discount_value DECIMAL(14,2) NOT NULL,
  minimum_order_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  maximum_discount DECIMAL(14,2) NULL,
  usage_limit INT NULL,
  usage_per_user INT NULL,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_coupons_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_coupons_active_dates (status,starts_at,ends_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS promotions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  promotion_type ENUM('offer','discount','deal','featured','banner','other') NOT NULL,
  description TEXT NULL,
  banner_image VARCHAR(255) NULL,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  status ENUM('draft','active','inactive','expired') NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_promotions_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_promotions_status_dates (status,starts_at,ends_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS promotion_products (
  promotion_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  promotional_price DECIMAL(14,2) NULL,
  PRIMARY KEY (promotion_id,product_id),
  CONSTRAINT fk_promotion_products_promotion FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE CASCADE,
  CONSTRAINT fk_promotion_products_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. ORDERS, PAYMENTS, SHIPPING, RETURNS AND REFUNDS
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(50) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  billing_address_id BIGINT UNSIGNED NULL,
  shipping_address_id BIGINT UNSIGNED NULL,
  coupon_id BIGINT UNSIGNED NULL,
  currency CHAR(3) NOT NULL DEFAULT 'BDT',
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  shipping_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  payment_status ENUM('unpaid','pending','paid','partially_refunded','refunded','failed') NOT NULL DEFAULT 'unpaid',
  order_status ENUM('pending_payment','confirmed','processing','ready_to_ship','shipped','out_for_delivery','delivered','completed','cancelled','return_requested','returned','refunded') NOT NULL DEFAULT 'pending_payment',
  customer_note TEXT NULL,
  placed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_orders_billing_address FOREIGN KEY (billing_address_id) REFERENCES user_addresses(id) ON DELETE SET NULL,
  CONSTRAINT fk_orders_shipping_address FOREIGN KEY (shipping_address_id) REFERENCES user_addresses(id) ON DELETE SET NULL,
  CONSTRAINT fk_orders_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL,
  INDEX idx_orders_customer_date (customer_id,placed_at),
  INDEX idx_orders_status_date (order_status,placed_at),
  INDEX idx_orders_payment_status (payment_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  vendor_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  variant_id BIGINT UNSIGNED NULL,
  product_name VARCHAR(220) NOT NULL,
  sku VARCHAR(100) NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(14,2) NOT NULL,
  discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  tax_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  line_total DECIMAL(14,2) NOT NULL,
  vendor_order_status ENUM('pending','accepted','rejected','processing','ready_to_ship','shipped','delivered','completed','cancelled','returned','refunded') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_items_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id),
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_order_items_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
  INDEX idx_order_items_vendor_status (vendor_id,vendor_order_status),
  INDEX idx_order_items_product (product_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  order_item_id BIGINT UNSIGNED NULL,
  old_status VARCHAR(50) NULL,
  new_status VARCHAR(50) NOT NULL,
  note TEXT NULL,
  changed_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_order_history_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_history_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_order_history_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_order_history_order_date (order_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payment_gateways (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gateway_name VARCHAR(100) NOT NULL,
  gateway_code VARCHAR(80) NOT NULL UNIQUE,
  credentials_encrypted TEXT NULL,
  environment ENUM('sandbox','live') NOT NULL DEFAULT 'sandbox',
  configuration_json JSON NULL,
  status TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  gateway_id BIGINT UNSIGNED NULL,
  transaction_reference VARCHAR(150) NULL UNIQUE,
  gateway_transaction_id VARCHAR(190) NULL,
  payment_method VARCHAR(80) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'BDT',
  status ENUM('initiated','pending','success','failed','cancelled','refunded','partially_refunded') NOT NULL DEFAULT 'initiated',
  gateway_response JSON NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_payments_gateway FOREIGN KEY (gateway_id) REFERENCES payment_gateways(id) ON DELETE SET NULL,
  INDEX idx_payments_order_status (order_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS shipping_methods (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  base_charge DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  status TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS shipments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  order_item_id BIGINT UNSIGNED NULL,
  vendor_id BIGINT UNSIGNED NOT NULL,
  shipping_method_id BIGINT UNSIGNED NULL,
  courier_name VARCHAR(120) NULL,
  tracking_number VARCHAR(150) NULL,
  shipping_charge DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  status ENUM('pending','ready_to_ship','shipped','in_transit','out_for_delivery','delivered','failed','returned') NOT NULL DEFAULT 'pending',
  shipped_at DATETIME NULL,
  delivered_at DATETIME NULL,
  tracking_url VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_shipments_order FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_shipments_order_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_shipments_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id),
  CONSTRAINT fk_shipments_method FOREIGN KEY (shipping_method_id) REFERENCES shipping_methods(id) ON DELETE SET NULL,
  INDEX idx_shipments_tracking (tracking_number),
  INDEX idx_shipments_vendor_status (vendor_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS return_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_number VARCHAR(50) NOT NULL UNIQUE,
  order_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  reason TEXT NOT NULL,
  status ENUM('requested','approved','rejected','received','refunded','closed') NOT NULL DEFAULT 'requested',
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_returns_order FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_returns_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_returns_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_returns_status (status,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS return_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  return_request_id BIGINT UNSIGNED NOT NULL,
  order_item_id BIGINT UNSIGNED NOT NULL,
  quantity INT NOT NULL,
  condition_note TEXT NULL,
  CONSTRAINT fk_return_items_request FOREIGN KEY (return_request_id) REFERENCES return_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_return_items_order_item FOREIGN KEY (order_item_id) REFERENCES order_items(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS refunds (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  payment_id BIGINT UNSIGNED NULL,
  return_request_id BIGINT UNSIGNED NULL,
  refund_reference VARCHAR(100) NOT NULL UNIQUE,
  amount DECIMAL(14,2) NOT NULL,
  reason TEXT NULL,
  status ENUM('requested','approved','processing','completed','rejected','failed') NOT NULL DEFAULT 'requested',
  processed_by BIGINT UNSIGNED NULL,
  processed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_refunds_order FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_refunds_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
  CONSTRAINT fk_refunds_return FOREIGN KEY (return_request_id) REFERENCES return_requests(id) ON DELETE SET NULL,
  CONSTRAINT fk_refunds_processor FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_refunds_status (status,created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. COMMISSIONS, VENDOR WALLET, PAYOUTS AND AFFILIATE
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS commission_rules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  vendor_id BIGINT UNSIGNED NULL,
  category_id BIGINT UNSIGNED NULL,
  product_category_id BIGINT UNSIGNED NULL,
  commission_type ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
  commission_value DECIMAL(14,4) NOT NULL,
  priority INT NOT NULL DEFAULT 0,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_commission_rules_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
  CONSTRAINT fk_commission_rules_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
  CONSTRAINT fk_commission_rules_product_category FOREIGN KEY (product_category_id) REFERENCES product_categories(id) ON DELETE CASCADE,
  CONSTRAINT fk_commission_rules_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_commission_rules_active (status,priority,starts_at,ends_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vendor_commissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vendor_id BIGINT UNSIGNED NOT NULL,
  order_item_id BIGINT UNSIGNED NOT NULL,
  commission_rule_id BIGINT UNSIGNED NULL,
  gross_amount DECIMAL(14,2) NOT NULL,
  commission_amount DECIMAL(14,2) NOT NULL,
  vendor_net_amount DECIMAL(14,2) NOT NULL,
  status ENUM('pending','confirmed','reversed') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_vendor_commissions_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id),
  CONSTRAINT fk_vendor_commissions_item FOREIGN KEY (order_item_id) REFERENCES order_items(id),
  CONSTRAINT fk_vendor_commissions_rule FOREIGN KEY (commission_rule_id) REFERENCES commission_rules(id) ON DELETE SET NULL,
  UNIQUE KEY uq_vendor_commission_item (order_item_id),
  INDEX idx_vendor_commissions_vendor_status (vendor_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vendor_wallets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vendor_id BIGINT UNSIGNED NOT NULL UNIQUE,
  currency CHAR(3) NOT NULL DEFAULT 'BDT',
  available_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  pending_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  lifetime_earned DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_vendor_wallets_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallet_transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wallet_id BIGINT UNSIGNED NOT NULL,
  transaction_type ENUM('credit','debit','payout','refund','commission','adjustment') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  balance_after DECIMAL(14,2) NOT NULL,
  reference_type VARCHAR(60) NULL,
  reference_id BIGINT UNSIGNED NULL,
  description VARCHAR(500) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wallet_transactions_wallet FOREIGN KEY (wallet_id) REFERENCES vendor_wallets(id),
  CONSTRAINT fk_wallet_transactions_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_wallet_transactions_wallet_date (wallet_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payout_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payout_number VARCHAR(50) NOT NULL UNIQUE,
  vendor_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  payment_method VARCHAR(80) NOT NULL,
  account_name VARCHAR(150) NULL,
  account_number_encrypted TEXT NULL,
  bank_or_provider VARCHAR(150) NULL,
  status ENUM('requested','approved','processing','paid','rejected','cancelled') NOT NULL DEFAULT 'requested',
  transaction_reference VARCHAR(150) NULL,
  note TEXT NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payout_requests_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id),
  CONSTRAINT fk_payout_requests_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_payout_requests_vendor_status (vendor_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS affiliate_profiles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  affiliate_code VARCHAR(80) NOT NULL UNIQUE,
  commission_rate DECIMAL(8,4) NULL,
  status ENUM('pending','active','inactive','suspended') NOT NULL DEFAULT 'pending',
  approved_by BIGINT UNSIGNED NULL,
  approved_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_affiliate_profiles_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_affiliate_profiles_approver FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS affiliate_clicks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  affiliate_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  tracking_code VARCHAR(120) NOT NULL,
  visitor_token VARCHAR(120) NULL,
  ip_address VARCHAR(45) NULL,
  clicked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_affiliate_clicks_affiliate FOREIGN KEY (affiliate_id) REFERENCES affiliate_profiles(id),
  CONSTRAINT fk_affiliate_clicks_product FOREIGN KEY (product_id) REFERENCES products(id),
  INDEX idx_affiliate_clicks_tracking (tracking_code,clicked_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS affiliate_commissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  affiliate_id BIGINT UNSIGNED NOT NULL,
  order_item_id BIGINT UNSIGNED NOT NULL,
  commission_amount DECIMAL(14,2) NOT NULL,
  status ENUM('pending','approved','paid','reversed') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_affiliate_commissions_affiliate FOREIGN KEY (affiliate_id) REFERENCES affiliate_profiles(id),
  CONSTRAINT fk_affiliate_commissions_item FOREIGN KEY (order_item_id) REFERENCES order_items(id),
  UNIQUE KEY uq_affiliate_commission_item (affiliate_id,order_item_id),
  INDEX idx_affiliate_commissions_status (affiliate_id,status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. REVIEWS, SUPPORT AND NOTIFICATIONS
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  order_item_id BIGINT UNSIGNED NULL,
  rating TINYINT UNSIGNED NOT NULL,
  title VARCHAR(190) NULL,
  review_text TEXT NULL,
  status ENUM('pending','approved','rejected','hidden') NOT NULL DEFAULT 'pending',
  reviewed_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES users(id),
  CONSTRAINT fk_reviews_order_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_reviews_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_reviews_product_status (product_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS support_tickets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_number VARCHAR(50) NOT NULL UNIQUE,
  user_id BIGINT UNSIGNED NOT NULL,
  assigned_to BIGINT UNSIGNED NULL,
  subject VARCHAR(220) NOT NULL,
  category VARCHAR(100) NULL,
  priority ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  status ENUM('open','in_progress','waiting_customer','resolved','closed') NOT NULL DEFAULT 'open',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_support_tickets_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_support_tickets_assignee FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_support_tickets_status_priority (status,priority)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS support_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id BIGINT UNSIGNED NOT NULL,
  sender_id BIGINT UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  attachment_path VARCHAR(255) NULL,
  is_internal_note TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_support_messages_ticket FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
  CONSTRAINT fk_support_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id),
  INDEX idx_support_messages_ticket_date (ticket_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  title VARCHAR(190) NOT NULL,
  message TEXT NOT NULL,
  notification_type VARCHAR(80) NOT NULL DEFAULT 'general',
  reference_type VARCHAR(80) NULL,
  reference_id BIGINT UNSIGNED NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notifications_user_read_date (user_id,is_read,created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8. CONTENT, GLOBAL SETTINGS, AUDIT AND SYSTEM OPERATIONS
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS banners (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  subtitle VARCHAR(255) NULL,
  image_path VARCHAR(255) NOT NULL,
  target_url VARCHAR(500) NULL,
  placement VARCHAR(80) NOT NULL DEFAULT 'homepage',
  sort_order INT NOT NULL DEFAULT 0,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_banners_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_banners_placement_status (placement,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS system_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_group VARCHAR(100) NOT NULL DEFAULT 'general',
  setting_key VARCHAR(150) NOT NULL UNIQUE,
  setting_value LONGTEXT NULL,
  value_type ENUM('string','integer','decimal','boolean','json','encrypted') NOT NULL DEFAULT 'string',
  is_public TINYINT(1) NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_system_settings_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_system_settings_group (setting_group)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  module_name VARCHAR(100) NOT NULL,
  action VARCHAR(100) NOT NULL,
  description TEXT NULL,
  target_type VARCHAR(100) NULL,
  target_id BIGINT UNSIGNED NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_admin_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_admin_activity_user_date (user_id,created_at),
  INDEX idx_admin_activity_module_action (module_name,action)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  login_identifier VARCHAR(190) NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  status ENUM('success','failed','locked_out','logout') NOT NULL,
  failure_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_login_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_login_logs_user_date (user_id,created_at),
  INDEX idx_login_logs_ip_date (ip_address,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS system_backups (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  backup_name VARCHAR(190) NOT NULL,
  file_path VARCHAR(500) NOT NULL,
  file_size BIGINT UNSIGNED NULL,
  backup_type ENUM('manual','scheduled') NOT NULL DEFAULT 'manual',
  status ENUM('queued','running','completed','failed') NOT NULL DEFAULT 'queued',
  started_at DATETIME NULL,
  completed_at DATETIME NULL,
  created_by BIGINT UNSIGNED NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_system_backups_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_system_backups_status_date (status,created_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9. DEFAULT LOOKUP DATA AND BASE SETTINGS
-- ------------------------------------------------------------

INSERT IGNORE INTO roles (name,slug,description,is_system_role) VALUES
('Super Admin','super-admin','Full platform configuration and administration',1),
('General Admin','general-admin','Marketplace operations administrator',1),
('Product Manager','product-manager','Product review and category operations',1),
('Vendor Manager','vendor-manager','Vendor verification and store operations',1),
('Order Manager','order-manager','Order and delivery operations',1),
('Finance Manager','finance-manager','Payments, commissions and payouts',1),
('Customer Support','customer-support','Customer and vendor support',1),
('Marketing Manager','marketing-manager','Promotions, banners and coupons',1),
('Report Viewer','report-viewer','Read-only reports access',1);

INSERT IGNORE INTO product_types (name,slug,description,sort_order) VALUES
('New','new','Brand-new product',1),
('Old','old','Used or second-hand product',2);

INSERT IGNORE INTO product_categories
(name,slug,description,requires_offer_dates,requires_discount_price,requires_wholesale_rules,requires_affiliate_rules,sort_order)
VALUES
('Regular','regular','Standard product listing',0,0,0,0,1),
('Offer','offer','Special promotional offer',1,0,0,0,2),
('Discount','discount','Reduced-price product',0,1,0,0,3),
('Deal','deal','Special deal or campaign product',1,0,0,0,4),
('Fixed','fixed','Fixed-price product',0,0,0,0,5),
('Affiliate','affiliate','Affiliate-promoted product',0,0,0,1,6),
('Wholesale','wholesale','Bulk-selling product',0,0,1,0,7);

INSERT IGNORE INTO categories (name,slug,sort_order,status) VALUES
('Electronics & Gadgets','electronics-gadgets',1,1),
('Fashion & Apparel','fashion-apparel',2,1),
('Home & Living','home-living',3,1),
('Sports & Outdoor','sports-outdoor',4,1),
('Beauty & Personal Care','beauty-personal-care',5,1),
('Books & Stationery','books-stationery',6,1),
('Vehicles & Accessories','vehicles-accessories',7,1),
('Machinery & Tools','machinery-tools',8,1);

INSERT IGNORE INTO system_settings (setting_group,setting_key,setting_value,value_type,is_public) VALUES
('general','site_name','Business Hub','string',1),
('general','site_tagline','Shop • Deal • Grow','string',1),
('general','default_currency','BDT','string',1),
('general','default_country','Bangladesh','string',1),
('general','timezone','Asia/Dhaka','string',0),
('products','product_approval_required','1','boolean',0),
('vendors','vendor_approval_required','1','boolean',0),
('orders','allow_guest_checkout','0','boolean',1),
('finance','default_commission_percent','5.00','decimal',0),
('uploads','max_product_image_mb','5','integer',0);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- END OF BUSINESS HUB DATABASE
-- ============================================================

-- IMPORTANT IMPLEMENTATION NOTES:
-- 1. Create the first System Admin through a secure setup script.
--    Do not insert a plain-text password into this SQL file.
-- 2. Hash passwords in PHP using password_hash() and verify using
--    password_verify().
-- 3. Encrypt payment gateway credentials and payout account details
--    in application code; never store raw secrets.
-- 4. Wrap checkout, payment confirmation, stock deduction, refunds,
--    wallet changes and payouts in database transactions.
-- 5. Enforce vendor ownership and role permissions in PHP middleware
--    and controller/service code. Foreign keys alone do not provide
--    tenant-level authorization.
-- 6. Validate gateway signatures/webhooks and make callbacks idempotent.
-- 7. Use a separate protected backup process; do not expose backup
--    files through the public web directory.
