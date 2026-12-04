-- GOLI GAME v10: customer accounts, server-side checkout and private receipts
-- Run AFTER goli-game-v9-migration.sql. Back up the database first.
ALTER TABLE orders
  ADD COLUMN customer_note TEXT NULL,
  ADD COLUMN stock_reserved TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN stock_released TINYINT(1) NOT NULL DEFAULT 0;

CREATE INDEX idx_orders_user_created ON orders (user_id, created_at);
CREATE INDEX idx_orders_payment_status ON orders (payment_status);

-- Keep receipt files outside the public web root when possible. This project
-- stores them in private_uploads/ and serves them only through admin/receipt.php.
