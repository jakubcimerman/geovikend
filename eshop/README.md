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
- Change a price and check the first order retains its original price. Cancel it and check all stock returns exactly once. Stock adjustments are signed changes, not replacement totals.
- Place another order, mark paid, verify the pickup code and confirm collection. A second lookup should report prior collection. A volunteer should see only pickup controls.
- Verify delivery, the draft PDF, bank details and pickup attachment using a controlled mailbox before any public use.

## Before launch

Confirm accounting documents, VAT breakdown and numbering, payment QR integration, seller terms and privacy notices. Add operational safeguards including login throttling, audit history, mail retries and backups. Current scope excludes partial payments, refund recording, exports, sales reports and camera scanning. Cancellation of paid orders requires manual refund review. Overdue reservations require manual cancellation. Event dates are fixed for May 2027. Shirt sizes and the single color are provisional. Customer limits use email as an approximation.
