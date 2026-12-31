-- Preserve referral sponsorship separately from binary-tree placement.
-- Run after binary_commission_module_v1.sql.

USE `business_hub`;

SET @has_sponsor_column = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'binary_customers'
    AND COLUMN_NAME = 'sponsor_customer_id'
);
SET @migration_sql = IF(
  @has_sponsor_column = 0,
  'ALTER TABLE binary_customers ADD COLUMN sponsor_customer_id BIGINT UNSIGNED NULL AFTER customer_id',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @has_sponsor_index = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'binary_customers'
    AND INDEX_NAME = 'idx_binary_sponsor'
);
SET @migration_sql = IF(
  @has_sponsor_index = 0,
  'CREATE INDEX idx_binary_sponsor ON binary_customers (sponsor_customer_id, parent_customer_id)',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @has_sponsor_fk = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'binary_customers'
    AND CONSTRAINT_NAME = 'fk_binary_customers_sponsor'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @migration_sql = IF(
  @has_sponsor_fk = 0,
  'ALTER TABLE binary_customers ADD CONSTRAINT fk_binary_customers_sponsor FOREIGN KEY (sponsor_customer_id) REFERENCES users(id) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

UPDATE binary_customers bc
INNER JOIN binary_placement_audit audit
  ON audit.customer_id = bc.customer_id
 AND audit.reason = 'Referral registration'
SET bc.sponsor_customer_id = audit.new_parent_customer_id
WHERE bc.sponsor_customer_id IS NULL
  AND audit.new_parent_customer_id IS NOT NULL;
