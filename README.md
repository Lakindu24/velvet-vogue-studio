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
Default `payment_mode=demo` implements a local test workflow with successful and failed outcomes, no real card form or funds. COD is an order-recording flow, not an actual delivery service. To exercise the real hosted PayHere **sandbox** integration, create a sandbox merchant account and obtain its merchant ID and domain-approved merchant secret. Configure `VV_STUDIO_PAYMENT_MODE=sandbox`, `VV_STUDIO_MERCHANT_ID`, `VV_STUDIO_MERCHANT_SECRET`, `VV_STUDIO_PUBLIC_URL` (the public HTTPS application base, e.g. `https://your-test-domain.example/VelvetVogueStudio`). The gateway must be able to reach `/payhere-notify.php`; localhost cannot receive a PayHere server callback. Environment variables are preferred; do not commit credentials. The sandbox uses signed checkout POST requests and verifies callback signature, merchant, order reference, currency and amount before recording payment. Redirects alone do not mark an order as paid. Repeat callbacks are handled with transaction/row locking. If a late success arrives after cancellation and stock release, the order moves to Review, requiring operator reconciliation. Pending orders reserve stock; cancel abandoned orders manually in the customer account. Do not start a second payment while the first is processing. No live endpoint is enabled. For production, implement expiry/reconciliation, refunds, audit records, monitoring, fraud controls, approved merchant settings and complete security testing before accepting money.

Official API reference: https://support.payhere.lk/api-%26-mobile-sdk/checkout-api

## Customer care
The support form creates a ticket and displays a reference. Admin → Inquiries can write a reply, mark it Replied or Closed. Signed-in customers see their own tickets in Account; guests can use their ticket reference and matching email in the lookup. Actual direct contact links are enabled by setting `VV_STUDIO_SUPPORT_EMAIL`, `VV_STUDIO_SUPPORT_PHONE` and `VV_STUDIO_SUPPORT_WHATSAPP` (international digits only, without +). No contact details were provided; none are invented. Email sending, SMS and WhatsApp API automation are not included; the portal is the built-in communication channel.

## Photos and colours
The eight sample products show local reference photos and digitally recoloured previews for their alternate swatches. In Colour images & inventory in the admin product editor, upload a JPEG, PNG or WebP to replace the preview for an individual colour. The existing swatch and stock values are preserved. See `docs/IMAGE-REFERENCES.md` for source and preview details.

## Size guide
Product pages include a modal size chart with UK and Sri Lankan retail labels and indicative centimetre measurements; type-specific charts cover men's/unisex tops, women's garments, trousers, and one-size bags. There is no single universal Sri Lankan sizing standard; these are example brand-specific conversions. Validate against supplier measurements before real sales. 

## Development and test status
PHP syntax checks, JS syntax checks, 15 helper tests and 30 fixture-based desktop/mobile page checks passed. Additional fixture interactions verify colour switching, size modal, quantity stepper, mobile navigation and filter expansion. The isolated browser fixtures render the PHP templates with sample data, not actual database transactions. No PHP MySQL driver or MySQL server was available in the build environment. Database import, auth, persistence, checkout, and real PayHere sandbox callbacks require local integration verification. See `docs/TEST-PLAN.md`, `docs/HELPER-RESULTS.txt`, and `docs/preview/RESULTS.txt`. Run `php tests/helpers.php` locally. Do not claim pending tests as passed in an assessment. 

## Structure
- `index.php` routing, common header/footer and page rendering
- `includes/` configuration, PDO, validation, POST actions, views, admin
- `assets/` CSS, JS, sample images and uploaded product photos
- `database/schema.sql` MySQL tables and seeds
- `payhere-notify.php` hosted payment notification endpoint
- `scripts/manage-user.php` CLI-only admin provisioning
- `docs/` original wireframes, references, requirements, test plan and interface previews

All product data, delivery fee and measurements are illustrative assignment assumptions. For a public store use HTTPS, a restricted DB user, real approved stock data/photos, backups, abuse controls and a privacy policy. Understand and verify the implementation before assessment; follow institutional academic integrity requirements.
