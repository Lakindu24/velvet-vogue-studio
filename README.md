# Velvet Vogue Studio — independent application (Design 03)

An editorial clothing storefront implemented in HTML5, CSS3, vanilla JavaScript, PHP 8.1+ and MySQL 8 / MariaDB (InnoDB). The original 28-tab medium-fidelity Draw.io file is in `docs/Original-Wireframes.drawio`. This database and folder are distinct from the other two Velvet Vogue implementations.

## Start with XAMPP (Windows)
1. Extract the archive and copy `VelvetVogueStudio` into `C:\xampp\htdocs\`.
2. Start Apache and MySQL from the XAMPP control panel. Open `http://localhost/phpmyadmin/` and import `database/schema.sql`. It creates `velvet_vogue_studio`, eight sample products, 24 colour records and 108 size/colour stock variants. Reimporting inserts missing sample rows only; do not use it as a production migration. If your database username, password or port differs, set them in `includes/config.php` or through the environment variables documented there.
3. Open `http://localhost/VelvetVogueStudio/` in a browser. Register a customer in Account. Add items to the bag, select a payment method and submit an order. For the local card test, select success or failure on the subsequent test page. No card data is requested or stored.
4. To create an administrator, open Command Prompt:

```bat
cd /d C:\xampp\htdocs\VelvetVogueStudio
C:\xampp\php\php.exe scripts\manage-user.php create-admin admin@velvetvogue.test "Velvet Vogue Admin"
```

Choose a strong password at the prompt (input is visible); sign in using Account. Admin access is determined by the server's stored role, not a client-side selection. Use `reset-password` with the same script for operator-assisted resets. Ensure Apache can write to `assets/uploads/` for new product images. PHP requires PDO and pdo_mysql, sessions, openssl and fileinfo; Apache must honor the included .htaccess access restrictions.

## Card payments

For local XAMPP testing, choose **Sample card (local testing)** at checkout. Enter your own dummy values or select **Fill sample card details**, then place the order. Checkout accepts a dummy card number of 12 to 19 digits, an expiry in MM/YY format, and a 3- or 4-digit dummy security code. The receipt stores the sample name, card label, last four digits, and expiry. The full number and security code stay in the browser. For an existing local database, import `database/migrations/001_order_sample_cards.sql` into `velvet_vogue_studio` before using this feature. Set `VV_STUDIO_LOCAL_SAMPLE_CARD=0` to hide the option locally.

After choosing **Card payment** and submitting checkout, the customer is sent to the PayHere hosted payment page. PayHere handles card entry. The storefront waits for a signed server notification before confirming the order. If the handoff form does not submit automatically, it provides a **Continue to PayHere** button.

To enable the PayHere sandbox, use an HTTPS deployment with a separate test database and an approved merchant integration for that domain. Set `VV_STUDIO_PAYMENT_MODE=sandbox`, `VV_STUDIO_MERCHANT_ID`, `VV_STUDIO_MERCHANT_SECRET`, and `VV_STUDIO_PUBLIC_URL` to the staging application base URL. The storefront must be on that domain, and PayHere must be able to reach its `/payhere-notify.php` URL. Enter PayHere test cards on the hosted page. Cash on delivery remains available when card payment is disabled.

- [PayHere Checkout API](https://support.payhere.lk/api-%26-mobile-sdk/checkout-api)
- [PayHere sandbox test cards](https://support.payhere.lk/sandbox-and-testing)

## Customer care
The support form creates a ticket and displays a reference. Admin → Inquiries can write a reply, mark it Replied or Closed. Signed-in customers see their own tickets in Account; guests can use their ticket reference and matching email in the lookup. Actual direct contact links are enabled by setting `VV_STUDIO_SUPPORT_EMAIL`, `VV_STUDIO_SUPPORT_PHONE` and `VV_STUDIO_SUPPORT_WHATSAPP` (international digits only, without +). No contact details were provided; none are invented. Email sending, SMS and WhatsApp API automation are not included; the portal is the built-in communication channel.

## Photos and colours
The eight sample products show local reference photos and digitally recoloured previews for their alternate swatches. In Colour images & inventory in the admin product editor, upload a JPEG, PNG or WebP to replace the preview for an individual colour. The existing swatch and stock values are preserved. See `docs/IMAGE-REFERENCES.md` for source and preview details.

## Size guide
Product pages include a modal size chart with UK and Sri Lankan retail labels and indicative centimetre measurements; type-specific charts cover men's/unisex tops, women's garments, trousers, and one-size bags. There is no single universal Sri Lankan sizing standard; these are example brand-specific conversions. Validate against supplier measurements before real sales. 

## Development and test status
Run `php tests/helpers.php` for the helper checks. `tests/payment-flow.py` runs against a seeded, isolated localhost instance and covers registration, cash on delivery, card availability, and inventory changes. With `VV_PAYMENT_TEST_SECRET` set to the isolated instance's fixture secret, it also verifies the hosted checkout handoff, signed fields and callback handling. The hosted PayHere test-card transaction still requires an authorised staging environment. See `docs/TEST-PLAN.md` for the broader acceptance checklist.

## Structure
- `index.php` routing, common header/footer and page rendering
- `includes/` configuration, PDO, validation, POST actions, views, admin
- `assets/` CSS, JS, sample images and uploaded product photos
- `database/schema.sql` MySQL tables and seeds
- `payhere-notify.php` hosted payment notification endpoint
- `scripts/manage-user.php` CLI-only admin provisioning
- `docs/` original wireframes, references, requirements, test plan and interface previews

All product data, delivery fee and measurements are illustrative assignment assumptions. For a public store use HTTPS, a restricted DB user, real approved stock data/photos, backups, abuse controls and a privacy policy. Understand and verify the implementation before assessment; follow institutional academic integrity requirements.
