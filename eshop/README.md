# GeoVíkend shop prototype

Use a private test deployment with fictitious customer data. An unlisted path is still reachable. There is no mail sandbox. With SMTP configured, real messages are sent.

1. Create a fresh MariaDB database and import schema.sql once. Give the app account SELECT, INSERT and UPDATE access. Prices are stored as integer cents. The stock column holds remaining units.
2. Copy config.example.php to config.php and set the database DSN and credentials. This local file is ignored by Git. Serve PHP through HTTPS. Block HTTP access to config files, SQL, vendor and Composer files.
3. Generate separate admin and volunteer hashes locally with PHP, for example by running the following Bash commands for each role.

   ~~~bash
   read -rs -p "Password: " shop_password
   printf '%s' "$shop_password" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT), PHP_EOL;'
   unset shop_password
   ~~~

   Paste each hash into the corresponding single-quoted config value. Empty hashes disable login. Set open to false to close checkout.
4. For mail, run `composer install --no-dev --optimize-autoloader` here on PHP 8.4 with pdo_mysql, DOM, XMLWriter, iconv and mbstring. Upload vendor with the app if Composer is unavailable on the host. Set seller (full legal details), beneficiary, IBAN, SMTP credentials and from address. SMTP uses STARTTLS on port 587.
5. Open the directory URL for customers and admin.php for staff. No rewrite rules or fixed base URL are needed. Without mail settings or vendor, orders still reserve stock and the admin shows failed delivery. Resend after configuration. Marking paid generates a pickup code. Reissuing a code invalidates the previous one. Enter the code manually or with a keyboard-style scanner, then confirm handover.

## Test checklist

- A fresh shop has 85 silver, 85 copper and 300 SWG sets. Order five of each, five pairs and two shirts. Expect €430, 75 silver, 75 copper and 295 sets. Try another pair using the same email. It should be rejected.
- Change a price and check the first order retains its original price. Cancel it and check all stock returns exactly once. Set the total quantity including all non-cancelled orders. Changing the total never releases reserved units.
- Place another order, mark paid, verify the pickup code and confirm collection. A second lookup should report prior collection. A volunteer should see only pickup controls.
- Verify delivery, the draft PDF, bank details and pickup attachment using a controlled mailbox before any public use.

## Before launch

Confirm accounting documents, VAT breakdown and numbering, payment QR integration, seller terms and privacy notices. Add operational safeguards including login throttling, audit history, mail retries and backups. Current scope excludes partial payments, refund recording, exports, sales reports and camera scanning. Cancellation of paid orders requires manual refund review. Overdue reservations require manual cancellation. Event dates are fixed for May 2027. Shirt sizes and the single color are provisional. Customer limits use email as an approximation.

## Storefront content

For an existing shop back up the database, import `upgrade-legal.sql` once in phpMyAdmin before switching PHP files, and keep the existing config.php. Never rerun schema.sql on a populated shop. Upload admin.php, core.php, index.php, init.php, lang.php, mail.php, policies.php, legal.php, withdraw.php, shop.css and shop.js. Do not upload the SQL files to the web root.

Copy the new public settings from config.example.php into your local config.php. The seller field supports line breaks and also appears on the draft PDF. Use contact_email for a public inbox, returns for a physical return address, pickup for the exact collection point and hours, shop_url for the public storefront URL, supervisor for the competent authority and address, and retention for the confirmed privacy details. Only email is shown as a contact channel. Resolve the phone requirement before public sales.

For each product add a description under sk and, optionally, en, cs, de, pl and hu. Include materials, contents, identifiers, shirt fibre composition and safety information where relevant. Set manufacturer to the public contact and responsible operator details. Review all visible placeholders and legal drafts before taking orders.

The order email attaches the Slovak terms, returns and complaint text captured at checkout. Older orders have no historical snapshot. Withdrawal notices remain available when open is false. Matching order email addresses receive an automatic acknowledgement when SMTP works. Other addresses and failed deliveries need immediate staff follow-up in admin.php. Verify the request before sending a receipt or changing an order. Marking a notice handled does not cancel an order, change stock or execute a refund.

For gallery photos upload numbered files like photos/copper/01.webp and photos/copper/02.jpg. Folder names are copper, silver, pair, swg and shirt. Lowercase jpg, jpeg, webp and png are supported. The first file in natural name order is the thumbnail. Use only public product photos. Empty folders use placeholders.

See [the launch checklist](launch-checklist.md) for missing legal content and features.
