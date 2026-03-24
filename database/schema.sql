-- ============================================================
-- RestaurantOS v2 — Database Schema
-- Import: phpMyAdmin → Create DB "restaurantos_v2" → Import this file
-- CLI:    mysql -u root -p < database/schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS restaurantos_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurantos_v2;

-- ── Users ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id              INT           AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100)  NOT NULL,
    email           VARCHAR(150)  UNIQUE,
    role            ENUM('Admin','Waiter','Cashier','Kitchen') NOT NULL DEFAULT 'Waiter',
    username        VARCHAR(50)   NOT NULL UNIQUE,
    password        VARCHAR(255)  NOT NULL,
    is_active       TINYINT(1)    NOT NULL DEFAULT 1,
    last_login      DATETIME      NULL,
    failed_attempts TINYINT       NOT NULL DEFAULT 0,
    locked_until    DATETIME      NULL,
    created_at      DATETIME      DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Default password for all accounts: "password"
INSERT INTO users (name, role, username, password) VALUES
('Administrator', 'Admin',   'admin',   '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Head Waiter',   'Waiter',  'waiter',  '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Kitchen Lead',  'Kitchen', 'kitchen', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Cashier One',   'Cashier', 'cashier', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- ── Restaurant tables ────────────────────────────────────
CREATE TABLE IF NOT EXISTS restaurant_tables (
    id      INT         AUTO_INCREMENT PRIMARY KEY,
    label   VARCHAR(50) NOT NULL DEFAULT '',
    section VARCHAR(50) NOT NULL DEFAULT 'Main',
    seats   INT         NOT NULL DEFAULT 4,
    status  ENUM('available','occupied','reserved','cleaning') NOT NULL DEFAULT 'available',
    since   DATETIME    NULL,
    UNIQUE KEY uq_label (label)
);

INSERT INTO restaurant_tables (label, section, seats) VALUES
('T1','Main',2),('T2','Main',2),('T3','Main',4),('T4','Main',4),
('T5','Main',4),('T6','Main',6),('T7','Bar',2),('T8','Bar',4),
('T9','Patio',4),('T10','Patio',2),('T11','Patio',6),('T12','Private',8);

-- ── Menu categories ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS menu_categories (
    id         INT         AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(80) NOT NULL UNIQUE,
    sort_order TINYINT     NOT NULL DEFAULT 0,
    created_at DATETIME    DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO menu_categories (name, sort_order) VALUES
('Starters',1),('Mains',2),('Desserts',3),('Drinks',4),('Specials',5);

-- ── Menu items ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS menu_items (
    id             INT          AUTO_INCREMENT PRIMARY KEY,
    category_id    INT          NOT NULL,
    name           VARCHAR(150) NOT NULL,
    description    TEXT,
    price          DECIMAL(8,2) NOT NULL,
    cost_price     DECIMAL(8,2) NULL,
    allergens      VARCHAR(255) NULL,
    prep_time_mins TINYINT      NOT NULL DEFAULT 15,
    available      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at     DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES menu_categories(id) ON DELETE RESTRICT
);

INSERT INTO menu_items (category_id, name, description, price, cost_price, prep_time_mins) VALUES
(1,'Tomato Bruschetta',    'Toasted ciabatta, cherry tomatoes, fresh basil',        6.50,  1.80,  8),
(1,'Soup of the Day',      'Ask your waiter for today\'s selection',                 5.50,  1.20, 10),
(1,'Calamari Fritti',      'Crispy squid rings with aioli dipping sauce',            8.00,  2.50, 12),
(1,'Chicken Caesar Salad', 'Romaine, parmesan, croutons, Caesar dressing',          12.50,  3.50,  8),
(2,'Grilled Salmon',       'Atlantic salmon, lemon butter, seasonal vegetables',    18.50,  7.00, 20),
(2,'8oz Ribeye Steak',     'Served with fries, grilled tomato and mushroom',        26.00, 10.00, 25),
(2,'Mushroom Risotto',     'Arborio rice, mixed mushrooms, truffle oil',            14.00,  4.50, 20),
(2,'Fish & Chips',         'Beer-battered cod, chips, mushy peas, tartare sauce',   15.50,  5.00, 18),
(2,'Chicken Tikka Masala', 'Marinated chicken, spiced tomato sauce, steamed rice',  15.00,  4.80, 20),
(3,'Chocolate Lava Cake',  'Warm chocolate sponge with vanilla ice cream',           7.50,  2.00, 12),
(3,'Crème Brûlée',         'Classic French vanilla custard, caramelised sugar',      6.50,  1.80,  8),
(3,'Sticky Toffee Pudding','Served with clotted cream or custard',                   6.00,  1.60,  8),
(4,'Still Water 500ml',    '',                                                        2.50,  0.30,  2),
(4,'Sparkling Water 500ml','',                                                        2.50,  0.30,  2),
(4,'House Red Wine 175ml', 'Merlot blend, smooth and fruity',                        6.50,  1.80,  2),
(4,'House White Wine 175ml','Sauvignon Blanc, crisp and fresh',                      6.50,  1.80,  2),
(4,'Craft Beer 330ml',     'Local IPA, hoppy and refreshing',                        5.50,  1.50,  2),
(5,'Chef\'s Special',      'Ask your waiter for today\'s chef special',             22.00,  7.00, 25);

-- ── Discounts ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS discounts (
    id          INT          AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(30)  NOT NULL UNIQUE,
    description VARCHAR(100),
    type        ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    value       DECIMAL(8,2) NOT NULL,
    min_spend   DECIMAL(8,2) NOT NULL DEFAULT 0,
    max_uses    INT          NULL,
    uses_count  INT          NOT NULL DEFAULT 0,
    valid_from  DATE         NULL,
    valid_until DATE         NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO discounts (code, description, type, value, min_spend) VALUES
('STAFF10',  'Staff 10% discount',    'percent', 10.00,  0.00),
('LOYALTY5', '5% loyalty reward',     'percent',  5.00, 20.00),
('HAPPY2',   'Happy hour £2 off',     'fixed',    2.00, 10.00);

-- ── Bookings ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS bookings (
    id           INT          AUTO_INCREMENT PRIMARY KEY,
    guest_name   VARCHAR(100) NOT NULL,
    guest_phone  VARCHAR(20)  NULL,
    guest_email  VARCHAR(150) NULL,
    date         DATE         NOT NULL,
    time         TIME         NOT NULL,
    guests       INT          NOT NULL DEFAULT 2,
    table_id     INT          NOT NULL,
    notes        TEXT,
    status       ENUM('confirmed','cancelled','completed','no_show') NOT NULL DEFAULT 'confirmed',
    created_by   INT          NULL,
    created_at   DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (table_id)   REFERENCES restaurant_tables(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ── Orders ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
    id              INT          AUTO_INCREMENT PRIMARY KEY,
    table_id        INT          NOT NULL,
    waiter_id       INT          NOT NULL,
    status          ENUM('pending','preparing','ready','served','cancelled') NOT NULL DEFAULT 'pending',
    notes           TEXT,
    paid            TINYINT(1)   NOT NULL DEFAULT 0,
    discount_id     INT          NULL,
    discount_amount DECIMAL(8,2) NOT NULL DEFAULT 0,
    subtotal        DECIMAL(8,2) NOT NULL DEFAULT 0,
    vat             DECIMAL(8,2) NOT NULL DEFAULT 0,
    service_charge  DECIMAL(8,2) NOT NULL DEFAULT 0,
    total           DECIMAL(8,2) NOT NULL DEFAULT 0,
    cover_count     TINYINT      NOT NULL DEFAULT 1,
    source          ENUM('dine_in','takeaway','delivery') NOT NULL DEFAULT 'dine_in',
    created_at      DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    paid_at         DATETIME     NULL,
    FOREIGN KEY (table_id)    REFERENCES restaurant_tables(id) ON DELETE CASCADE,
    FOREIGN KEY (waiter_id)   REFERENCES users(id)             ON DELETE RESTRICT,
    FOREIGN KEY (discount_id) REFERENCES discounts(id)         ON DELETE SET NULL
);

-- ── Order items ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS order_items (
    id              INT          AUTO_INCREMENT PRIMARY KEY,
    order_id        INT          NOT NULL,
    menu_item_id    INT          NOT NULL,
    qty             INT          NOT NULL DEFAULT 1,
    unit_price      DECIMAL(8,2) NOT NULL,
    line_total      DECIMAL(8,2) NOT NULL,
    special_request VARCHAR(255) NULL,
    voided          TINYINT(1)   NOT NULL DEFAULT 0,
    voided_by       INT          NULL,
    voided_at       DATETIME     NULL,
    FOREIGN KEY (order_id)     REFERENCES orders(id)     ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE RESTRICT,
    FOREIGN KEY (voided_by)    REFERENCES users(id)      ON DELETE SET NULL
);

-- ── Payments ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS payments (
    id           INT          AUTO_INCREMENT PRIMARY KEY,
    order_id     INT          NOT NULL,
    amount       DECIMAL(8,2) NOT NULL,
    method       ENUM('cash','card','contactless','voucher','account') NOT NULL,
    reference    VARCHAR(100) NULL,
    processed_by INT          NULL,
    created_at   DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id)     REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id)  ON DELETE SET NULL
);

-- ── Audit log ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS audit_log (
    id          BIGINT       AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NULL,
    action      VARCHAR(60)  NOT NULL,
    entity_type VARCHAR(40)  NULL,
    entity_id   INT          NULL,
    details     TEXT         NULL,
    ip_address  VARCHAR(45)  NULL,
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ── Indexes ───────────────────────────────────────────────
CREATE INDEX idx_orders_status    ON orders(status, paid);
CREATE INDEX idx_orders_waiter    ON orders(waiter_id, paid);
CREATE INDEX idx_orders_table     ON orders(table_id, paid);
CREATE INDEX idx_orders_paid_at   ON orders(paid_at);
CREATE INDEX idx_order_items_ord  ON order_items(order_id);
CREATE INDEX idx_order_items_menu ON order_items(menu_item_id);
CREATE INDEX idx_bookings_date    ON bookings(date, status);
CREATE INDEX idx_menu_items_cat   ON menu_items(category_id, available);
CREATE INDEX idx_audit_user       ON audit_log(user_id, created_at);
CREATE INDEX idx_audit_entity     ON audit_log(entity_type, entity_id);
