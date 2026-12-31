-- Expands gift package occasions and adds optional recipient preferences.
-- Run after vendor_gift_packages_v1.sql.
USE `business_hub`;

ALTER TABLE vendor_gift_packages
  MODIFY purpose VARCHAR(60) NOT NULL,
  ADD COLUMN age_range VARCHAR(30) NULL AFTER other_purpose,
  ADD COLUMN gender ENUM('male','female','both') NULL AFTER age_range,
  ADD COLUMN living_place ENUM('city','village','other') NULL AFTER gender,
  ADD COLUMN other_living_place VARCHAR(120) NULL AFTER living_place;

UPDATE vendor_gift_packages
SET purpose = CASE purpose
  WHEN 'birthday' THEN 'birthday_gift'
  WHEN 'anniversary' THEN 'wedding_anniversary'
  WHEN 'marriage' THEN 'marriage_gift'
  WHEN 'special_day' THEN 'all_special_occasions'
  ELSE purpose
END
WHERE purpose IN ('birthday','anniversary','marriage','special_day');
