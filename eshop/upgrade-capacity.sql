-- Existing shops only. Back up first and pause writes during this one-time upgrade.
ALTER TABLE products ADD COLUMN IF NOT EXISTS capacity INT UNSIGNED NULL;

UPDATE products p
LEFT JOIN (
    SELECT i.sku, SUM(i.qty) qty
    FROM items i JOIN orders o ON o.id=i.order_id
    WHERE o.cancelled IS NULL GROUP BY i.sku
) singles ON singles.sku=p.sku
SET p.capacity=p.stock + COALESCE(singles.qty,0) +
    CASE WHEN p.sku IN ('silver','copper') THEN
        (SELECT COALESCE(SUM(i.qty),0) FROM items i JOIN orders o ON o.id=i.order_id
         WHERE o.cancelled IS NULL AND i.sku='pair')
    ELSE 0 END
WHERE p.stock IS NOT NULL AND p.capacity IS NULL;

-- Only the line items belonging to a deleted order should disappear with it.
SET @old_fk = (SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='items' AND COLUMN_NAME='order_id'
    AND REFERENCED_TABLE_NAME='orders' LIMIT 1);
SET @change_fk = CONCAT('ALTER TABLE items DROP FOREIGN KEY `', REPLACE(@old_fk,'`','``'),
    '`, ADD FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE');
PREPARE change_fk FROM @change_fk;
EXECUTE change_fk;
DEALLOCATE PREPARE change_fk;
ALTER TABLE products DROP COLUMN stock;
SELECT sku, capacity FROM products;
