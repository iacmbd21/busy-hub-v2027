-- Adds a vendor-controlled availability switch independent of quantity tracking.
-- Run after business_hub_database_v1.sql.
USE `business_hub`;

ALTER TABLE product_stock
  ADD COLUMN is_in_stock TINYINT(1) NOT NULL DEFAULT 1 AFTER quantity;
