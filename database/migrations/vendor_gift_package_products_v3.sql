-- Publishes gift packages as normal vendor products.
-- Run after vendor_gift_package_occasions_v2.sql and product_stock_availability_v1.sql.
USE `business_hub`;

ALTER TABLE vendor_gift_packages
  ADD COLUMN package_name VARCHAR(220) NULL AFTER vendor_id,
  ADD COLUMN package_product_id BIGINT UNSIGNED NULL AFTER package_price,
  ADD UNIQUE KEY uq_vendor_gift_package_product (package_product_id),
  ADD CONSTRAINT fk_vendor_gift_package_product
    FOREIGN KEY (package_product_id) REFERENCES products(id) ON DELETE SET NULL;

INSERT INTO products
  (vendor_id,category_id,product_type_id,product_category_id,sku,name,slug,short_description,description,return_allowed,status)
SELECT gp.vendor_id,
       source_product.category_id,
       source_product.product_type_id,
       source_product.product_category_id,
       CONCAT('GIFT-',gp.id),
       CONCAT('Gift Package for ',
         CASE gp.purpose
           WHEN 'birthday_gift' THEN 'Birthday Gift'
           WHEN 'wedding_gift' THEN 'Wedding Gift'
           WHEN 'wedding_anniversary' THEN 'Wedding Anniversary'
           WHEN 'valentines_day' THEN 'Valentine''s Day'
           WHEN 'engagement_gift' THEN 'Engagement Gift'
           WHEN 'marriage_gift' THEN 'Marriage Gift'
           WHEN 'friendship_day' THEN 'Friendship Day'
           WHEN 'mothers_day' THEN 'Mother''s Day'
           WHEN 'fathers_day' THEN 'Father''s Day'
           WHEN 'brothers_day' THEN 'Brother''s Day'
           WHEN 'sisters_day' THEN 'Sister''s Day'
           WHEN 'childrens_day' THEN 'Children''s Day'
           WHEN 'teachers_day' THEN 'Teacher''s Day'
           WHEN 'graduation_gift' THEN 'Graduation Gift'
           WHEN 'new_baby_gift' THEN 'New Baby Gift'
           WHEN 'baby_shower' THEN 'Baby Shower'
           WHEN 'housewarming_gift' THEN 'Housewarming Gift'
           WHEN 'new_home_gift' THEN 'New Home Gift'
           WHEN 'new_job_gift' THEN 'New Job Gift'
           WHEN 'promotion_celebration' THEN 'Promotion Celebration'
           WHEN 'achievement_celebration' THEN 'Achievement Celebration'
           WHEN 'congratulations_gift' THEN 'Congratulations Gift'
           WHEN 'thank_you_gift' THEN 'Thank You Gift'
           WHEN 'sorry_gift' THEN 'Sorry Gift'
           WHEN 'get_well_soon_gift' THEN 'Get Well Soon Gift'
           WHEN 'farewell_gift' THEN 'Farewell Gift'
           WHEN 'welcome_gift' THEN 'Welcome Gift'
           WHEN 'romantic_gift' THEN 'Romantic Gift'
           WHEN 'love_relationship' THEN 'Love & Relationship'
           WHEN 'corporate_gift' THEN 'Corporate Gift'
           WHEN 'employee_appreciation' THEN 'Employee Appreciation'
           WHEN 'client_appreciation' THEN 'Client Appreciation'
           WHEN 'business_gift' THEN 'Business Gift'
           WHEN 'eid_gift' THEN 'Eid Gift'
           WHEN 'ramadan_gift' THEN 'Ramadan Gift'
           WHEN 'christmas_gift' THEN 'Christmas Gift'
           WHEN 'new_year_gift' THEN 'New Year Gift'
           WHEN 'bengali_new_year_gift' THEN 'Bengali New Year Gift'
           WHEN 'durga_puja_gift' THEN 'Durga Puja Gift'
           WHEN 'diwali_gift' THEN 'Diwali Gift'
           WHEN 'wedding_reception' THEN 'Wedding Reception'
           WHEN 'surprise_gift' THEN 'Surprise Gift'
           WHEN 'self_care_gift' THEN 'Self-Care Gift'
           WHEN 'seasonal_gift' THEN 'Seasonal Gift'
           WHEN 'all_special_occasions' THEN 'All Special Occasions'
           WHEN 'other' THEN COALESCE(NULLIF(gp.other_purpose,''),'Custom')
           ELSE REPLACE(gp.purpose,'_',' ')
         END,
         ' #',gp.id),
       CONCAT('gift-package-',gp.id,'-',gp.vendor_id),
       CONCAT('Curated gift package for ',
         CASE WHEN gp.purpose='other' THEN COALESCE(NULLIF(gp.other_purpose,''),'a special occasion')
              ELSE REPLACE(gp.purpose,'_',' ') END),
       CONCAT('Gift package contents: ',components.product_names),
       source_product.return_allowed,
       'pending'
FROM vendor_gift_packages gp
JOIN (
  SELECT gpi.package_id,
         MIN(gpi.product_id) AS first_product_id,
         GROUP_CONCAT(p.name ORDER BY gpi.sort_order,p.name SEPARATOR ', ') AS product_names,
         SUM(pp.wholesale_price) AS wholesale_total,
         COUNT(*) AS item_count,
         COUNT(pp.wholesale_price) AS wholesale_count
  FROM vendor_gift_package_items gpi
  JOIN products p ON p.id=gpi.product_id
  LEFT JOIN (
    SELECT product_id,MAX(id) AS id FROM product_prices GROUP BY product_id
  ) latest_price ON latest_price.product_id=p.id
  LEFT JOIN product_prices pp ON pp.id=latest_price.id
  GROUP BY gpi.package_id
) components ON components.package_id=gp.id
JOIN products source_product ON source_product.id=components.first_product_id
WHERE gp.package_product_id IS NULL;

INSERT INTO product_prices (product_id,regular_price,selling_price,wholesale_price)
SELECT bundle.id,gp.package_price,gp.package_price,
       CASE WHEN components.wholesale_count=components.item_count THEN components.wholesale_total ELSE NULL END
FROM vendor_gift_packages gp
JOIN products bundle ON bundle.vendor_id=gp.vendor_id AND bundle.sku=CONCAT('GIFT-',gp.id)
JOIN (
  SELECT gpi.package_id,
         SUM(pp.wholesale_price) AS wholesale_total,
         COUNT(*) AS item_count,
         COUNT(pp.wholesale_price) AS wholesale_count
  FROM vendor_gift_package_items gpi
  JOIN products p ON p.id=gpi.product_id
  LEFT JOIN (
    SELECT product_id,MAX(id) AS id FROM product_prices GROUP BY product_id
  ) latest_price ON latest_price.product_id=p.id
  LEFT JOIN product_prices pp ON pp.id=latest_price.id
  GROUP BY gpi.package_id
) components ON components.package_id=gp.id
WHERE gp.package_product_id IS NULL;

INSERT INTO product_stock (product_id,quantity,is_in_stock)
SELECT bundle.id,0,1
FROM vendor_gift_packages gp
JOIN products bundle ON bundle.vendor_id=gp.vendor_id AND bundle.sku=CONCAT('GIFT-',gp.id)
WHERE gp.package_product_id IS NULL;

INSERT INTO product_images (product_id,image_path,alt_text,is_primary,sort_order)
SELECT bundle.id,photo.image_path,'Gift package',1,0
FROM vendor_gift_packages gp
JOIN products bundle ON bundle.vendor_id=gp.vendor_id AND bundle.sku=CONCAT('GIFT-',gp.id)
JOIN (
  SELECT package_id,MIN(sort_order) AS sort_order
  FROM vendor_gift_package_items
  GROUP BY package_id
) first_item ON first_item.package_id=gp.id
JOIN vendor_gift_package_items gpi
  ON gpi.package_id=first_item.package_id AND gpi.sort_order=first_item.sort_order
JOIN (
  SELECT pi.product_id,pi.image_path,
         ROW_NUMBER() OVER (PARTITION BY pi.product_id ORDER BY pi.is_primary DESC,pi.sort_order,pi.id) AS image_rank
  FROM product_images pi
) photo ON photo.product_id=gpi.product_id AND photo.image_rank=1
WHERE gp.package_product_id IS NULL;

UPDATE vendor_gift_packages gp
JOIN products bundle ON bundle.vendor_id=gp.vendor_id AND bundle.sku=CONCAT('GIFT-',gp.id)
SET gp.package_product_id=bundle.id,
    gp.package_name=bundle.name
WHERE gp.package_product_id IS NULL;
