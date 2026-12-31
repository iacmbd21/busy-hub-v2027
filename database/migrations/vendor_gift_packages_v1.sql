-- Vendor-curated gift package collections. Run after the base marketplace schema.
USE `business_hub`;

CREATE TABLE IF NOT EXISTS vendor_gift_packages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  vendor_id BIGINT UNSIGNED NOT NULL,
  purpose ENUM('birthday','anniversary','valentines_day','marriage','special_day','other') NOT NULL,
  other_purpose VARCHAR(120) NULL,
  package_price DECIMAL(14,2) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_vendor_gift_package_vendor FOREIGN KEY (vendor_id) REFERENCES vendors(id) ON DELETE CASCADE,
  INDEX idx_vendor_gift_packages_vendor (vendor_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vendor_gift_package_items (
  package_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (package_id,product_id),
  CONSTRAINT fk_vendor_gift_package_item_package FOREIGN KEY (package_id) REFERENCES vendor_gift_packages(id) ON DELETE CASCADE,
  CONSTRAINT fk_vendor_gift_package_item_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_vendor_gift_package_items_product (product_id)
) ENGINE=InnoDB;
