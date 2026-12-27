USE campus_lost_found;


INSERT IGNORE INTO categories (name) VALUES
('Electronics'),
('Bags'),
('Bottles'),
('Keys'),
('Books'),
('Clothing'),
('ID & Cards'),
('Other');

ALTER TABLE items
    ADD COLUMN item_now VARCHAR(30) NULL AFTER contact_phone,
    ADD COLUMN confirmed TINYINT(1) NOT NULL DEFAULT 0 AFTER item_now;


DESCRIBE items;
SELECT id, name FROM categories ORDER BY name;
