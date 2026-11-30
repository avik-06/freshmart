-- FreshMart Mini: schema + seed data.
--
-- Setup:
--   mysql -u root -e "CREATE DATABASE freshmart_mini CHARACTER SET utf8mb4;"
--   mysql -u root freshmart_mini < schema.sql
--
-- Tables, matching the pipeline's steps:
--   users        -> step 1  (login/register)
--   addresses    -> step 1b (customer delivery addresses)
--   products     -> step 2  (shop)
--   cart_items   -> step 3  (cart)
--   orders, order_items, payments -> steps 4-6 (checkout, tracking, staff accept/advance)
--   settings     -> store hours, read by checkout.php's open/closed gate
--   scheduled_demand -> optional future-dated orders (orders.scheduled_for
--     IS NULL means a normal "now" order, unchanged from before; this
--     table only gets a row when a customer explicitly schedules an
--     order for a later date in checkout.php — it's a plain record
--     for staff to see, not a booking/capacity system)

SET NAMES utf8mb4;

CREATE TABLE users (
  id            BIGINT AUTO_INCREMENT PRIMARY KEY,
  role          ENUM('customer','staff') NOT NULL,
  name          VARCHAR(100) NOT NULL,
  phone         VARCHAR(15) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE addresses (
  id         BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id    BIGINT NOT NULL,
  label      VARCHAR(40) NOT NULL,
  line1      VARCHAR(200) NOT NULL,
  line2      VARCHAR(200) NULL,
  is_default BOOLEAN NOT NULL DEFAULT FALSE,
  CONSTRAINT fk_addresses_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (
  id        BIGINT AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(150) NOT NULL,
  price     DECIMAL(10,2) NOT NULL,
  stock_qty INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cart_items (
  user_id    BIGINT NOT NULL,
  product_id BIGINT NOT NULL,
  qty        INT NOT NULL,
  PRIMARY KEY (user_id, product_id),
  CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
  id             BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id        BIGINT NOT NULL,
  status         ENUM('placed','accepted','delivered','cancelled') NOT NULL DEFAULT 'placed',
  fulfilment     ENUM('delivery','pickup') NOT NULL DEFAULT 'delivery',
  scheduled_for  DATE NULL,
  address_id     BIGINT NULL,
  payment_method ENUM('cod','online') NOT NULL DEFAULT 'cod',
  payment_status ENUM('pending','paid') NOT NULL DEFAULT 'pending',
  total          DECIMAL(10,2) NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT fk_orders_address FOREIGN KEY (address_id) REFERENCES addresses (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_items (
  order_id   BIGINT NOT NULL,
  product_id BIGINT NOT NULL,
  qty        INT NOT NULL,
  price      DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (order_id, product_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders (id),
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
  id         BIGINT AUTO_INCREMENT PRIMARY KEY,
  order_id   BIGINT NOT NULL,
  method     VARCHAR(20) NOT NULL,
  status     VARCHAR(20) NOT NULL,
  amount     DECIMAL(10,2) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE settings (
  `key`   VARCHAR(100) NOT NULL PRIMARY KEY,
  `value` VARCHAR(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per product line of a scheduled order, so staff can see
-- (admin_demand.php) exactly what's been promised for a future day.
CREATE TABLE scheduled_demand (
  id         BIGINT AUTO_INCREMENT PRIMARY KEY,
  order_id   BIGINT NOT NULL,
  product_id BIGINT NOT NULL,
  qty        INT NOT NULL,
  for_date   DATE NOT NULL,
  CONSTRAINT fk_demand_order FOREIGN KEY (order_id) REFERENCES orders (id),
  CONSTRAINT fk_demand_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Demo accounts. Password for BOTH is: pass123
INSERT INTO users (role, name, phone, password_hash) VALUES
('staff',    'Atindra',  '9000000001', '$2y$10$cUqEj3qfM7IosBC04vshOOlhqXtQaT6OT.i6hSVvUUrig0gkk4tQ6'),
('customer', 'Avik',     '9100000001', '$2y$10$cUqEj3qfM7IosBC04vshOOlhqXtQaT6OT.i6hSVvUUrig0gkk4tQ6');

-- A starter address for the demo customer (user id 2), so the
-- delivery flow has something to pick from immediately.
INSERT INTO addresses (user_id, label, line1, line2, is_default) VALUES
(2, 'Home', '12 MG Road', 'Flat 3B', 1);

-- 10 products.
INSERT INTO products (name, price, stock_qty) VALUES
('Banana Robusta',    54.00,  60),
('Tomato',             42.00,  80),
('Toned Milk',         28.00, 100),
('Eggs White',         78.00,  60),
('Basmati Rice',      125.00,  50),
('Toor Dal',          165.00,  45),
('Glucose Biscuits',   28.00, 100),
('Tea Powder',        118.00,  45),
('Sandwich Bread',     42.00,  40),
('Dishwash Liquid',    99.00,  40);

-- Store hours: open every day 07:00-22:00 by default. Edited from
-- admin_settings.php; read by checkout.php's open/closed gate.
INSERT INTO settings (`key`, `value`) VALUES
('store.hours.mon', '07:00-22:00'),
('store.hours.tue', '07:00-22:00'),
('store.hours.wed', '07:00-22:00'),
('store.hours.thu', '07:00-22:00'),
('store.hours.fri', '07:00-22:00'),
('store.hours.sat', '07:00-22:00'),
('store.hours.sun', '07:00-22:00');
