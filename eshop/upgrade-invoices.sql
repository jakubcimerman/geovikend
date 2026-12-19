CREATE TABLE IF NOT EXISTS payment_receipts (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id INT UNSIGNED NOT NULL UNIQUE,
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO payment_receipts(order_id)
 SELECT o.id FROM orders o LEFT JOIN payment_receipts r ON r.order_id=o.id
 WHERE o.paid IS NOT NULL AND r.id IS NULL ORDER BY o.paid,o.id;
