<?php
namespace App\Services;

use App\Core\Database;
use App\Models\Product;
use PDO;
use RuntimeException;

class VendorGiftPackageService
{
    public const OCCASIONS = [
        'birthday_gift' => 'Birthday Gift',
        'wedding_gift' => 'Wedding Gift',
        'wedding_anniversary' => 'Wedding Anniversary',
        'valentines_day' => 'Valentine\'s Day',
        'engagement_gift' => 'Engagement Gift',
        'marriage_gift' => 'Marriage Gift',
        'friendship_day' => 'Friendship Day',
        'mothers_day' => 'Mother\'s Day',
        'fathers_day' => 'Father\'s Day',
        'brothers_day' => 'Brother\'s Day',
        'sisters_day' => 'Sister\'s Day',
        'childrens_day' => 'Children\'s Day',
        'teachers_day' => 'Teacher\'s Day',
        'graduation_gift' => 'Graduation Gift',
        'new_baby_gift' => 'New Baby Gift',
        'baby_shower' => 'Baby Shower',
        'housewarming_gift' => 'Housewarming Gift',
        'new_home_gift' => 'New Home Gift',
        'new_job_gift' => 'New Job Gift',
        'promotion_celebration' => 'Promotion Celebration',
        'achievement_celebration' => 'Achievement Celebration',
        'congratulations_gift' => 'Congratulations Gift',
        'thank_you_gift' => 'Thank You Gift',
        'sorry_gift' => 'Sorry Gift',
        'get_well_soon_gift' => 'Get Well Soon Gift',
        'farewell_gift' => 'Farewell Gift',
        'welcome_gift' => 'Welcome Gift',
        'romantic_gift' => 'Romantic Gift',
        'love_relationship' => 'Love & Relationship',
        'corporate_gift' => 'Corporate Gift',
        'employee_appreciation' => 'Employee Appreciation',
        'client_appreciation' => 'Client Appreciation',
        'business_gift' => 'Business Gift',
        'eid_gift' => 'Eid Gift',
        'ramadan_gift' => 'Ramadan Gift',
        'christmas_gift' => 'Christmas Gift',
        'new_year_gift' => 'New Year Gift',
        'bengali_new_year_gift' => 'Bengali New Year Gift',
        'durga_puja_gift' => 'Durga Puja Gift',
        'diwali_gift' => 'Diwali Gift',
        'wedding_reception' => 'Wedding Reception',
        'surprise_gift' => 'Surprise Gift',
        'self_care_gift' => 'Self-Care Gift',
        'seasonal_gift' => 'Seasonal Gift',
        'all_special_occasions' => 'All Special Occasions',
        'other' => 'Other',
    ];

    public const OCCASION_ICONS = [
        'birthday_gift' => '🎂',
        'wedding_gift' => '💍',
        'wedding_anniversary' => '💝',
        'valentines_day' => '❤️',
        'engagement_gift' => '💍',
        'marriage_gift' => '🥂',
        'friendship_day' => '🫶',
        'mothers_day' => '💐',
        'fathers_day' => '👔',
        'brothers_day' => '👬',
        'sisters_day' => '👭',
        'childrens_day' => '🧸',
        'teachers_day' => '📚',
        'graduation_gift' => '🎓',
        'new_baby_gift' => '🍼',
        'baby_shower' => '👶',
        'housewarming_gift' => '🏠',
        'new_home_gift' => '🏡',
        'new_job_gift' => '💼',
        'promotion_celebration' => '🚀',
        'achievement_celebration' => '🏆',
        'congratulations_gift' => '🎉',
        'thank_you_gift' => '🙏',
        'sorry_gift' => '💌',
        'get_well_soon_gift' => '🩺',
        'farewell_gift' => '👋',
        'welcome_gift' => '🎊',
        'romantic_gift' => '💘',
        'love_relationship' => '❤️',
        'corporate_gift' => '🏢',
        'employee_appreciation' => '👏',
        'client_appreciation' => '🤝',
        'business_gift' => '💼',
        'eid_gift' => '🌙',
        'ramadan_gift' => '🌙',
        'christmas_gift' => '🎄',
        'new_year_gift' => '🎆',
        'bengali_new_year_gift' => '🎊',
        'durga_puja_gift' => '🪔',
        'diwali_gift' => '🪔',
        'wedding_reception' => '🥂',
        'surprise_gift' => '🎁',
        'self_care_gift' => '🧖',
        'seasonal_gift' => '🍂',
        'all_special_occasions' => '✨',
        'other' => '📝',
    ];

    public const AGE_RANGES = [
        'baby_0_2' => 'Baby (0–2)',
        'child_3_12' => 'Child (3–12)',
        'teen_13_19' => 'Teen (13–19)',
        'adult_20_39' => 'Adult (20–39)',
        'middle_aged_40_59' => 'Middle-aged (40–59)',
        'senior_60_plus' => 'Senior (60+)',
        'all_ages' => 'All ages',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    /** @return list<array> */
    public function productsForVendor(int $vendorId): array
    {
        $query = $this->db->prepare(
            "SELECT p.id,p.name,p.sku,
                    COALESCE(NULLIF(pp.discount_price,0),pp.selling_price) AS effective_price,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.id
                     ORDER BY pi.is_primary DESC,pi.sort_order,pi.id LIMIT 1) AS image_path
             FROM products p
             JOIN (SELECT product_id,MAX(id) AS id FROM product_prices GROUP BY product_id) latest
               ON latest.product_id=p.id
             JOIN product_prices pp ON pp.id=latest.id
             LEFT JOIN product_stock ps ON ps.product_id=p.id
             WHERE p.vendor_id=? AND p.status IN ('approved','active') AND p.deleted_at IS NULL
               AND COALESCE(ps.is_in_stock,1)=1
               AND NOT EXISTS (
                 SELECT 1 FROM vendor_gift_packages existing_package
                 WHERE existing_package.package_product_id=p.id
               )
             ORDER BY p.name,p.id"
        );
        $query->execute([$vendorId]);
        return $query->fetchAll();
    }

    public function create(
        int $vendorId,
        string $purpose,
        string $otherPurpose,
        string $ageRange,
        string $gender,
        string $livingPlace,
        string $otherLivingPlace,
        float $packagePrice,
        array $productIds
    ): int {
        if (!array_key_exists($purpose, self::OCCASIONS)) {
            throw new RuntimeException('Choose a valid gift package purpose.');
        }
        $otherPurpose = trim($otherPurpose);
        if ($purpose === 'other' && ($otherPurpose === '' || mb_strlen($otherPurpose) > 120)) {
            throw new RuntimeException('Enter an occasion name of up to 120 characters.');
        }
        if ($purpose !== 'other') {
            $otherPurpose = '';
        }
        if ($ageRange !== '' && !array_key_exists($ageRange, self::AGE_RANGES)) {
            throw new RuntimeException('Choose a valid age range.');
        }
        if ($gender !== '' && !in_array($gender, ['male','female','both'], true)) {
            throw new RuntimeException('Choose a valid gender preference.');
        }
        if ($livingPlace !== '' && !in_array($livingPlace, ['city','village','other'], true)) {
            throw new RuntimeException('Choose a valid living place.');
        }
        $otherLivingPlace = trim($otherLivingPlace);
        if ($livingPlace === 'other' && ($otherLivingPlace === '' || mb_strlen($otherLivingPlace) > 120)) {
            throw new RuntimeException('Enter a living place of up to 120 characters.');
        }
        if ($livingPlace !== 'other') {
            $otherLivingPlace = '';
        }
        if (!is_finite($packagePrice) || $packagePrice <= 0) {
            throw new RuntimeException('Enter a package price greater than zero.');
        }
        if (count($productIds) < 2 || count($productIds) > 20) {
            throw new RuntimeException('Select between 2 and 20 products for a gift package.');
        }

        $productIds = array_values(array_unique($productIds));
        if (count($productIds) < 2) {
            throw new RuntimeException('Select at least 2 different products for a gift package.');
        }

        $this->db->beginTransaction();
        try {
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $available = $this->db->prepare(
                "SELECT p.id,p.category_id,p.subcategory_id,p.product_type_id,p.product_category_id,
                        p.return_allowed,p.name,p.sku,pp.wholesale_price,
                        (SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.id
                         ORDER BY pi.is_primary DESC,pi.sort_order,pi.id LIMIT 1) AS image_path
                 FROM products p
                 JOIN (SELECT product_id,MAX(id) AS id FROM product_prices GROUP BY product_id) latest
                   ON latest.product_id=p.id
                 JOIN product_prices pp ON pp.id=latest.id
                 LEFT JOIN product_stock ps ON ps.product_id=p.id
                 WHERE p.id IN ({$placeholders}) AND p.vendor_id=?
                   AND p.status IN ('approved','active') AND p.deleted_at IS NULL
                   AND COALESCE(ps.is_in_stock,1)=1
                   AND NOT EXISTS (
                     SELECT 1 FROM vendor_gift_packages existing_package
                     WHERE existing_package.package_product_id=p.id
                   )
                 FOR UPDATE"
            );
            $available->execute(array_merge($productIds, [$vendorId]));
            $selectedById = [];
            foreach ($available->fetchAll() as $product) {
                $selectedById[(int) $product['id']] = $product;
            }
            $availableIds = array_keys($selectedById);
            sort($availableIds);
            $expectedIds = $productIds;
            sort($expectedIds);
            if ($availableIds !== $expectedIds) {
                throw new RuntimeException('Choose only your approved, in-stock products.');
            }

            $selectedProducts = array_map(
                static fn(int $id): array => $selectedById[$id],
                $productIds
            );
            $occasion = $purpose === 'other' ? $otherPurpose : self::OCCASIONS[$purpose];
            $productNames = array_column($selectedProducts, 'name');
            $packageName = mb_substr(
                'Gift Package for ' . $occasion . ': ' . implode(' + ', $productNames),
                0,
                220
            );
            $description = "Curated gift package for {$occasion}.\n\nIncludes:\n- "
                . implode("\n- ", $productNames);
            $preferences = [];
            if ($ageRange !== '') {
                $preferences[] = 'Age: ' . self::AGE_RANGES[$ageRange];
            }
            if ($gender !== '') {
                $preferences[] = 'Gender: ' . ucfirst($gender);
            }
            if ($livingPlace !== '') {
                $preferences[] = 'Living place: '
                    . ($livingPlace === 'other' ? $otherLivingPlace : ucfirst($livingPlace));
            }
            if ($preferences) {
                $description .= "\n\nRecipient preferences: " . implode('; ', $preferences);
            }

            $this->db->prepare(
                'INSERT INTO vendor_gift_packages
                 (vendor_id,package_name,purpose,other_purpose,age_range,gender,living_place,other_living_place,package_price)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            )->execute([
                $vendorId,$packageName,$purpose,$otherPurpose?:null,$ageRange?:null,$gender?:null,
                $livingPlace?:null,$otherLivingPlace?:null,round($packagePrice,2),
            ]);
            $packageId = (int) $this->db->lastInsertId();

            $sku = 'GIFT-' . $packageId;
            $slug = 'gift-package-' . $packageId . '-' . $vendorId;
            $firstProduct = $selectedProducts[0];
            $productInsert = $this->db->prepare(
                "INSERT INTO products
                 (vendor_id,category_id,subcategory_id,product_type_id,product_category_id,sku,name,slug,
                  short_description,description,brand,return_allowed,status)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'pending')"
            );
            $productInsert->execute([
                $vendorId,
                $firstProduct['category_id'],
                $firstProduct['subcategory_id'],
                $firstProduct['product_type_id'],
                $firstProduct['product_category_id'],
                $sku,
                $packageName,
                $slug,
                mb_substr('Gift package for ' . $occasion . '.', 0, 500),
                $description,
                'Gift Package',
                (int) $firstProduct['return_allowed'],
            ]);
            $packageProductId = (int) $this->db->lastInsertId();

            $wholesalePrices = array_column($selectedProducts, 'wholesale_price');
            $wholesalePrice = count(array_filter(
                $wholesalePrices,
                static fn($value): bool => $value !== null
            )) === count($selectedProducts)
                ? round(array_sum(array_map('floatval', $wholesalePrices)), 2)
                : null;
            $this->db->prepare(
                'INSERT INTO product_prices (product_id,regular_price,selling_price,wholesale_price)
                 VALUES (?,?,?,?)'
            )->execute([$packageProductId, round($packagePrice, 2), round($packagePrice, 2), $wholesalePrice]);
            $this->db->prepare(
                'INSERT INTO product_stock (product_id,quantity,is_in_stock) VALUES (?,0,1)'
            )->execute([$packageProductId]);
            if (!empty($firstProduct['image_path'])) {
                $this->db->prepare(
                    'INSERT INTO product_images (product_id,image_path,alt_text,is_primary,sort_order)
                     VALUES (?,?,?,1,0)'
                )->execute([$packageProductId, $firstProduct['image_path'], $packageName]);
            }
            $this->db->prepare(
                'UPDATE vendor_gift_packages SET package_product_id=? WHERE id=?'
            )->execute([$packageProductId, $packageId]);

            $insert = $this->db->prepare(
                'INSERT INTO vendor_gift_package_items (package_id,product_id,sort_order) VALUES (?,?,?)'
            );
            foreach ($productIds as $index => $productId) {
                $insert->execute([$packageId, $productId, $index]);
            }

            $this->db->commit();
            return $packageId;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function forProduct(int $productId): ?array
    {
        $query = $this->db->prepare(
            'SELECT * FROM vendor_gift_packages WHERE package_product_id=? LIMIT 1'
        );
        $query->execute([$productId]);
        $package = $query->fetch();
        if (!$package) {
            return null;
        }

        $package['purpose_label'] = $package['purpose'] === 'other'
            ? ($package['other_purpose'] ?: self::OCCASIONS['other'])
            : (self::OCCASIONS[$package['purpose']] ?? $package['purpose']);
        $package['purpose_icon'] = self::OCCASION_ICONS[$package['purpose']] ?? '🎁';
        $items = $this->db->prepare(
            "SELECT p.id,p.name,p.short_description,pp.selling_price,pp.discount_price,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.id
                     ORDER BY pi.is_primary DESC,pi.sort_order,pi.id LIMIT 1) AS image_path
             FROM vendor_gift_package_items gi
             JOIN products p ON p.id=gi.product_id
             LEFT JOIN (SELECT product_id,MAX(id) AS id FROM product_prices GROUP BY product_id) latest
               ON latest.product_id=p.id
             LEFT JOIN product_prices pp ON pp.id=latest.id
             WHERE gi.package_id=?
             ORDER BY gi.sort_order,p.name"
        );
        $items->execute([(int) $package['id']]);
        $package['items'] = $items->fetchAll();
        $package['age_range_label'] = self::AGE_RANGES[$package['age_range'] ?? ''] ?? null;
        $package['gender_label'] = [
            'male' => 'Male',
            'female' => 'Female',
            'both' => 'All genders',
        ][$package['gender'] ?? ''] ?? null;
        $package['living_place_label'] = $package['living_place'] === 'other'
            ? ($package['other_living_place'] ?: 'Other')
            : (['city' => 'City', 'village' => 'Village'][$package['living_place'] ?? ''] ?? null);
        return $package;
    }

    /** @return list<array> */
    public function forVendor(int $vendorId): array
    {
        $packages = $this->db->prepare(
            'SELECT gp.*,product.name AS package_name,product.status AS product_status,
                    product.id AS listing_product_id,
                    CASE WHEN COALESCE(stock.is_in_stock,1)=1 AND '
                    . Product::giftPackageAvailableCondition('product')
                    . ' AND product.deleted_at IS NULL THEN 1 ELSE 0 END AS listing_in_stock,
                    COALESCE(price.selling_price,gp.package_price) AS current_package_price
             FROM vendor_gift_packages gp
             LEFT JOIN products product ON product.id=gp.package_product_id
             LEFT JOIN product_stock stock ON stock.product_id=product.id
             LEFT JOIN (SELECT product_id,MAX(id) AS id FROM product_prices GROUP BY product_id) latest
               ON latest.product_id=product.id
             LEFT JOIN product_prices price ON price.id=latest.id
             WHERE gp.vendor_id=? ORDER BY gp.created_at DESC,gp.id DESC'
        );
        $packages->execute([$vendorId]);
        $rows = $packages->fetchAll();
        if (!$rows) {
            return [];
        }

        $ids = array_map(static fn(array $row): int => (int) $row['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $items = $this->db->prepare(
            "SELECT gi.package_id,p.name,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.id
                     ORDER BY pi.is_primary DESC,pi.sort_order,pi.id LIMIT 1) AS image_path
             FROM vendor_gift_package_items gi
             JOIN products p ON p.id=gi.product_id
             WHERE gi.package_id IN ({$placeholders})
             ORDER BY gi.package_id,gi.sort_order,p.name"
        );
        $items->execute($ids);
        $itemsByPackage = [];
        foreach ($items->fetchAll() as $item) {
            $itemsByPackage[(int) $item['package_id']][] = $item;
        }
        foreach ($rows as &$row) {
            $row['items'] = $itemsByPackage[(int) $row['id']] ?? [];
            $row['product_names'] = array_column($row['items'], 'name');
        }
        unset($row);
        return $rows;
    }
}
