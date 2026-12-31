# Business Hub — Core PHP MVC Project

A starter marketplace application built with Core PHP 8.1+, MySQL 8+, PDO and a lightweight MVC structure.

## Included
- Public marketplace homepage and product details
- Customer cash-on-delivery checkout, order tracking and return requests
- Customer registration/login
- Vendor registration/login and vendor dashboard
- Vendor product create/edit/list with New/Old product type and Regular/Offer/Discount/Deal/Fixed/Affiliate/Wholesale category
- Admin dashboard, vendor verification, product approval, category management and order overview
- System Admin dashboard and system settings
- Public AI-assisted support chat with an administrator escalation inbox
- Role-aware navigation and protected routes
- PDO prepared statements, CSRF protection, password hashing and session login

## Requirements
- PHP 8.1+
- MySQL 8.0+
- Apache with `mod_rewrite` (or PHP built-in server for development)
- PHP extensions: pdo_mysql, mbstring, fileinfo

## Installation (XAMPP)
1. Extract the project into `C:\xampp\htdocs\business-hub`.
2. Create/import the database:
   - Open phpMyAdmin.
   - Import `database/business_hub_database_v1.sql`.
3. Import `database/migrations/product_stock_availability_v1.sql` and `database/migrations/vendor_gift_packages_v1.sql` after the base schema.
4. Import `database/migrations/vendor_gift_package_occasions_v2.sql` after `vendor_gift_packages_v1.sql`.
5. Import `database/migrations/vendor_gift_package_products_v3.sql` after the stock and gift-package migrations. Existing packages are converted into pending product listings.
6. Import `database/migrations/public_ai_support_chat_v1.sql` to create the public support inbox tables.
7. Copy `.env.example` to `.env` and update DB credentials.
8. Configure `OPENAI_API_KEY` in the server-side `.env` file to enable AI answers. Optionally set `OPENAI_MODEL` (defaults to `gpt-4o-mini`). Never expose the key in browser code.
9. Make `public/uploads/products` writable by the web server.
10. Open `http://localhost/business-hub/public/`.

If Apache rewrite is enabled, the included `public/.htaccess` routes requests to `index.php`.

## Create the first System Admin
1. Register a normal account from `/register`.
2. In phpMyAdmin run the following, replacing the email:
   ```sql
   UPDATE users SET user_type='system_admin', status='active'
   WHERE email='your-admin@example.com';
   ```
3. Log in again. The System Admin dashboard will be available.

For a production deployment, create the first system administrator using a one-time CLI setup script, remove public registration if required, configure HTTPS, mail, payment gateway webhooks, backups, and rate limiting.

## Demo flow
- Register a customer at `/register`.
- Register a vendor at `/vendor/register`.
- Vendor account requires admin verification before product publishing.
- Admin/System Admin can approve vendors and submitted products.
- Vendor products can be managed from `/vendor/products`.
- Vendors can turn product availability on/off with the stock checkbox. New products and price-only edits require admin approval; non-price edits do not.
- Vendors can create gift packages from approved, in-stock products at `/vendor/gift-packages`, with occasion, optional age/gender/living-place preferences, and a vendor-set sale price. Each package becomes a normal product listing, requires admin approval, and can then be purchased through the standard cart and checkout. Existing saved packages become pending product listings after migration; a package is unavailable while any included product is inactive or out of stock.

## Project structure
```text
app/
  Controllers/
  Core/
  Models/
  Views/
  Helpers/
config/
database/
public/
  assets/
  uploads/
routes/
storage/
```

## Binary Network & Commission Module
Implements the Busy Hub SRS for customer binary placement, personal/binary commissions, claim → wallet credit, and admin withdrawal payouts.

1. Import `database/binary_commission_module_v1.sql` after the base schema.
2. Import `database/marketplace_binary_sales_v1.sql` after the binary module.
3. Import `database/binary_referral_placement_v2.sql` to retain direct sponsors and enable customer referral placement.
4. Import `database/migrations/customer_product_stores_v1.sql` to enable customer product stores and per-item share attribution.
5. Import `database/migrations/order_margin_commissions_v1.sql` to enable per-order margin commissions.
6. Optional seed: `php scripts/seed_binary_profiles.php`
7. Daily/manual calc: `php scripts/run_binary_commissions.php` (or Admin → Binary Hub → Run calculation)
8. Customer hub: `/customer` (login as customer)
9. Admin hub: `/admin/binary`

Default policies (configurable under Admin → Commission Settings):
- Cash-on-delivery orders are recorded with vendor, buyer/referrer and Busy Hub fee attribution per item.
- Order margin commissions use discount price when set, otherwise selling price; commissionable amount is the positive difference from the saved wholesale price. Default shares are 15% to the buyer, 25% to the system admin, and a 60% upline pool split 50/30/20. Missing upline levels redistribute their share among available uplines. These entries are available to claim at checkout, alongside the existing personal and binary commission systems.
- The existing Busy Hub fee remains separate. Unclaimed order margin commissions are reversed for cancelled/refunded orders; already-claimed entries are flagged for admin recovery and are not automatically debited.
- Checkout uses bundled GeoNames country, administrative-region and city choices; unlisted places can be entered manually. GeoNames data is CC BY 4.0; see `public/assets/data/geonames/ATTRIBUTION.txt`.
- Customer return requests are accepted only during the configurable return window (12 hours by default); admins review and mark refunds after processing them.
- Binary sales are disabled until an admin enables them; the new binary rate and Busy Hub fee default to 0%.
- Binary volume is recognized only after delivery and the return window. Orders through a customer product-store link are attributed through that store owner's binary upline; ordinary orders continue to use the buyer's network.
- Customers can curate an approved-product list at `/customer/store` and share the resulting public `/store?ref=...` link. Vendors continue to fulfill each product and receive the vendor net sale amount.
- Carry-forward never expires; customer commissions are claimed into the customer wallet.
- Claim available immediately; withdrawals processed manually (bKash/Nagad/Bank)

To rebuild the bundled checkout locations, download GeoNames `countryInfo.txt`, `admin1CodesASCII.txt`, `admin2Codes.txt`, and `cities5000.zip`, extract `cities5000.txt`, then run `php scripts/build_global_location_data.php <source-directory> public/assets/data/geonames`.

The storefront contact strip uses the public `site_email`, `site_mobile`, and `social_facebook`, `social_instagram`, `social_youtube`, `social_whatsapp`, `social_tiktok`, `social_x`, and `social_linkedin` settings. Configure these under System Admin → System Settings; empty fields are hidden.

## Public AI Support Chat
- The public chat widget is available on storefront and public account pages. Visitors must consent to message processing by OpenAI before sending.
- AI answers use public site settings and the currently available product catalog. Messages and conversation history are stored in the application database; visitor name and email are optional and are not sent to OpenAI.
- Questions the assistant cannot confidently answer, explicit requests for a person, and AI service/configuration errors are escalated to the administrator inbox at `/admin/messages`.
- Admins can assign conversations to active administrators, reply in the inbox, and update their status. Visitors see admin replies in the chat while their browser session is available.

## Notes
- This is an operational MVP foundation, not a completed production marketplace.
- Payment gateway integration, SMS/email delivery, courier API integration, advanced reporting, product attributes UI, affiliate tracking settlement and automated accounting need provider credentials and further implementation.
- The SQL database is the 55-table `business_hub_database_v1.sql` supplied with this project, plus `binary_commission_module_v1.sql` for the commission module.
System Admin	demo.system-admin@busy-hub.test	HubDemo!a44e514bf6afc46e24af1828
Admin	demo.admin@busy-hub.test	HubDemo!d9495691adb3dbdb690fef4a
Vendor	demo.vendor@busy-hub.test	HubDemo!f328bc2d2d0f5f7e0f67a91a
Customer	demo.customer@busy-hub.test	HubDemo!363c3d20283e3b4d9747a1b3