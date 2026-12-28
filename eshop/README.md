# Stredoslovenský Geovíkend shop prototype

Use a private test deployment with fictitious customer data. An unlisted path is still reachable. There is no mail sandbox. With SMTP configured, real messages are sent.

1. Create a fresh MariaDB database and import schema.sql once. Give the app account SELECT, INSERT and UPDATE access. Prices are stored as integer cents. The capacity column holds total units including those already allocated.
2. Copy config.example.php to config.php and set the database DSN and credentials. This local file is ignored by Git. Serve PHP through HTTPS. Block HTTP access to config files, SQL, vendor and Composer files.
3. Generate separate admin and volunteer hashes locally with PHP, for example by running the following Bash commands for each role.

   ~~~bash
   read -rs -p "Password: " shop_password
   printf '%s' "$shop_password" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'
   unset shop_password
   ~~~

   Paste each hash into the corresponding single-quoted config value. Empty hashes disable login. Set open to false to close checkout.
4. For mail, run `composer install --no-dev --optimize-autoloader` here on PHP 8.4 with pdo_mysql, DOM, XMLWriter, iconv and mbstring. Upload vendor with the app if Composer is unavailable on the host. Set seller (full legal details), beneficiary, IBAN, SMTP credentials and from address. SMTP uses STARTTLS on port 587.
5. Open the directory URL for customers and admin.php for staff. No rewrite rules or fixed base URL are needed. Without mail settings or vendor, orders still reserve stock and the admin shows failed delivery. Resend after configuration. Marking paid generates a pickup code. Reissuing a code invalidates the previous one. On Výdaj, use Skenovať QR kód or enter the code manually, then confirm handover.

## Pickup camera

Upload scanner.js, lib/jsQR.js and lib/jsQR-LICENSE.txt with admin.php and shop.css. The decoder is jsQR 1.4.0, bundled from npm under Apache-2.0. No hosting installation is needed for scanning. Open Výdaj over HTTPS, tap Skenovať QR kód and allow camera access. The scanner prefers the rear camera and processes frames locally. Only the pickup code is submitted for lookup. Verify the items and tap Potvrdiť vydanie once. After a successful camera pickup the scanner attempts to reopen. If the device blocks this, tap the scan button again. Use manual entry if camera access is unavailable.

## Admin navigation and reports

Administrators see Prehľad, Objednávky, Storná a odstúpenia and Výdaj. Volunteers see only Výdaj. The overview includes uncollected and collected orders. Cancelled orders are excluded from sales and paid cancellations are listed for refund review. Payment status reflects manual confirmation, not account balance. Each pair counts once in sales and consumes both colors in stock. Shirt totals expand by cut and size.

In Objednávky select Exportovať, choose CSV or PDF and optionally include cancelled orders. Exports cover the complete list regardless of the search box. CSV uses UTF-8, semicolons and a decimal comma with one row per order and quantity columns for all variants. With Dompdf installed through Composer, PDF downloads directly. Otherwise choose Save as PDF in the browser print dialog. Both formats contain personal data. Store them securely.

## Manual database backup

Upload admin.php and backup.php together. In **Prehľad → Záloha databázy**, choose **Stiahnuť zálohu (.sql)**. This admin-only download contains the table definitions and rows for products, orders, items, withdrawals and admin_activity, including cancelled orders and historical terms. Other tables, database users, site files, configuration, email and photos are outside its scope. Keep a separate secure copy of the site and config.php.

The SQL file contains personal information and is not encrypted. Store it in a restricted, encrypted location outside the website. Do not send it by email. The shop uses a temporary stream while preparing the download and keeps no backup archive. Check that the file ends with the backup completion comment. Avoid schema changes while exporting.

To restore, select a new empty MariaDB database in phpMyAdmin and import the SQL file directly. Do not run schema.sql first. Check the row counts against the comments in the file, the newest orders and remaining stock before switching config.php to the restored database. Keep the original database until the restore is verified. For a live recovery, reconcile all orders, payments and collections after the backup time before reopening.

## Test checklist

- A fresh shop has 85 silver, 85 copper and 300 SWG sets. Order five of each, five pairs and two shirts. Expect €430, 75 silver, 75 copper and 295 sets. Try another pair using the same email. It should be rejected.
- Change a price and check the first order retains its original price. Cancel it and check all stock returns exactly once. Set the total quantity including all non-cancelled orders. Changing the total never releases reserved units.
- Place another order, mark paid, verify the pickup code and confirm collection. A second lookup should report prior collection. A volunteer should see only pickup controls.
- Verify delivery, the draft PDF, bank details and pickup attachment using a controlled mailbox before any public use.

## Before launch

Confirm accounting documents, VAT breakdown and numbering, seller terms and privacy notices. Add operational safeguards including login throttling, audit history, mail retries and backups. Current scope excludes partial payments and refund recording. Cancellation of paid orders requires manual refund review. Overdue reservations require manual cancellation. Event dates are fixed for May 2027. Shirt sizes and the single color are provisional. Customer limits use email as an approximation.

## Storefront content

### Upgrading an existing shop

1. Back up the database, pause checkout and staff edits, and keep the existing config.php. If the previous legal upgrade is missing, import upgrade-legal.sql first.
2. If products still has the stock column, import upgrade-capacity.sql once from phpMyAdmin in the selected database. This requires ALTER permissions. Never reimport schema.sql on a populated shop.
3. Deploy the PHP files including reports.php, layout.php and all policies-*.php translations, shop.css and shop.js. Keep SQL files out of the web root.
4. Check capacities in Ceny a dostupnosť before reopening. The upgrade adds outstanding allocations back to the old remaining amounts, including collected orders and both halves of a pair. It cannot infer units lost to previous manual deletions. If the original production totals still apply, set silver and copper to 85 each and SWG to 300. Use Uložiť zmeny once.

A cancellation releases units through the availability calculation. In a test database, deleting an order with foreign key checks enabled also deletes its item rows. Withdrawal notices remain independent records. Use cancellation for real orders to preserve history.

Legal text is available in all six languages. The SOI address and retention notice are in policies.php and the translated policy files. The shop specifies collection at the MEGA on 29 May 2027 in Banská Bystrica. Publish the exact location and hours in the event announcement logs. Old pickup, supervisor, retention and products settings are ignored.

The seller field supports line breaks and also appears on the draft PDF. Use contact_email for a public inbox, returns for a physical return address and shop_url for the public storefront URL. Only email is shown as a contact channel. Resolve the phone requirement before public sales.

Add product descriptions directly to PRODUCT_COPY in lang.php for sk, en, cs, de, pl and hu. Empty translations fall back to Slovak. Include materials, contents, identifiers, shirt fibre composition, safety information, manufacturer and responsible operator details where applicable. Review all visible placeholders and legal drafts before taking orders.

The order email attaches the checkout language version of the terms, returns and complaint text captured at checkout. Older orders have no historical snapshot. Withdrawal notices remain available when open is false. Matching order email addresses receive an automatic acknowledgement when SMTP works. Other addresses and failed deliveries need immediate staff follow-up in admin.php. Verify the request before sending a receipt or changing an order. Marking a notice handled does not cancel an order, change stock or execute a refund.

For gallery photos upload numbered files like photos/copper/01.webp and photos/copper/02.jpg. Folder names are copper, silver, pair, swg and shirt. Lowercase jpg, jpeg, webp and png are supported. The first file in natural name order is the thumbnail. Use only public product photos. Empty folders use placeholders.

See [the launch checklist](launch-checklist.md) for missing legal content and features.

## Gmail test

Use smtp.gmail.com on port 587 with STARTTLS. Set smtp_user and from to the sending Gmail address. Enable Google two-step verification and create a dedicated app password at https://myaccount.google.com/apppasswords. Enter it only in smtp_password in the private config.php. Keep account credentials out of Git and upload archives. Revoke the app password if it is exposed.

Deploy admin.php, mail.php and the entire vendor directory. Under Prehľad open Test odosielania e-mailov. The button sends a single message from the configured address to itself without creating an order. Check Gmail's Sent folder. SMTP acceptance alone does not confirm delivery. Confirm seller, beneficiary and iban before testing the full order flow. Use a controlled customer mailbox. Sending through Gmail stores order emails and attachments there, so review access and retention before public use.

## PAY by square

Upload admin.php, mail.php, payment.php, pay-frame.rgb.gz (keep this file compressed) and the updated vendor directory together. The encoder runs locally using paybysquare/php, BaconQrCode and PHP zlib. No bank service, shell program or SMTP connection is needed to show the QR on screen. Set beneficiary to the exact account holder name and iban to the bank account in config.php. The checksum check detects entry errors but does not confirm account ownership.

Under Prehľad → Test odosielania e-mailov a PAY by square → Test PAY by square, scan the sample with a supported banking app. Verify recipient, IBAN, EUR 1.00 and variable symbol 27003. Exit without authorising the payment. This preview does not create an order. Check a test order as well, including its confirmation email and proforma.

Unpaid, active orders use the saved total in EUR and 27 followed by the order ID padded to at least three digits as the variable symbol. The QR omits the optional execution date. The due date is displayed separately. Staff must still verify the incoming transfer before marking an order paid. New pickup emails use the separate collection code. Old email attachments are static and remain scannable after payment or cancellation.

The format and frame come from the [Slovak Banking Association PAY by square resources](https://www.sbaonline.sk/projekt/projekty-z-oblasti-platobnych-sluzieb/). The frame is the official logo_jpg/512/pay-bottom-dark.jpg represented as gzip-compressed 512 × 600 RGB pixels. Keep the 0.1.0 encoder pinned until checking the field layout and decoding QR images from the web, MIME message and rendered PDF again.

## Payment reminders

For existing shops, import upgrade-reminders.sql once before deploying admin.php, reminders.js, mail.php and lang.php. Fresh installs already include the columns in schema.sql.

Reconcile bank transfers before sending. In Objednávky, use Pripomenúť platbu for one unpaid order or Pripomenúť po splatnosti for all overdue orders across all filters. Review the recipients and keep the tab open during sending. Stopping finishes the current request. Refresh before retrying an interrupted batch. Each successful reminder is recorded per order and prevents another reminder that day (Europe/Bratislava). Ordinary confirmation resends remain separate.

## Staff activity

On existing installations import upgrade-activity.sql before uploading admin.php, activity.php, backup.php and shop.css. Fresh installs use schema.sql. The admin-only Denník aktivít page shows 50 entries at a time. Click an order number to see its history. Entries start at deployment and remain until removed from the database.

Shared logins identify roles only. The log records successful sign-ins, explicit sign-outs, product changes, order and pickup actions, withdrawal handling, email outcomes and export or backup requests. A request does not prove that the file was saved. Direct database changes and customer actions are outside this log.

## Customer order status

Upload status.php, core.php, mail.php, index.php, lang.php, admin.php and shop.css together. Set shop_url in config.php to the HTTPS storefront directory including its actual deployment path. Without a valid HTTPS URL the checkout link still works but emails omit it. No schema change is needed.

Checkout, order emails, payment reminders and pickup emails link to a read-only page. Anyone holding the signed link can see the items, total, status and outstanding payment instructions. Keep links and server access logs private. Links stay valid while the order and its original random request key exist. Pickup codes remain separate. Existing emails do not gain links retroactively.

## Slovak order documents

Import upgrade-invoices.sql once on existing installations before uploading invoices.php, mail.php, payment.php, admin.php and backup.php together. The payment_receipts table assigns BU numbers to existing paid orders in payment timestamp and order ID order. Check the starting numbers against any documents already issued elsewhere before deploying. New installations use schema.sql.

Order 3 uses GC27003 and VS 27003. Earlier emails may still show the old order ID as VS. The Slovak proforma uses the order date for issue and delivery, configured seller and bank details, and 23% VAT included in prices. The paid email attaches the receipt alongside the pickup code. Payment confirmation time supplies the receipt date. Resends reuse the archived PDFs.

## Private PDF archive

After upgrade-invoices.sql, import upgrade-archive.sql once on existing shops. Upload archive.php, invoices.php, mail.php, admin.php and backup.php together. New installations include both migrations in schema.sql. No public PDF directory or ZIP extension is required.

The order_documents table stores one original PDF per order and type before mail delivery. Admins can download individual files or use Objednávky → Stiahnuť všetky doklady (ZIP) for the entire archive including cancelled orders, independent of filters. Older missing documents can be generated individually with Vytvoriť PDF using current settings. The ZIP only includes stored documents. Activity logs record export requests.

Shop backups include the binary data as hexadecimal SQL, increasing backup size. Keep backups and downloads private. Cancelling an order preserves its files. Deleting its database row also deletes the archived files.
