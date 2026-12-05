-- Proposed schema extension; not installed. Money uses integer minor units/whole KC, never floating point.
ALTER TABLE clubs ADD COLUMN crest_config JSON NULL, ADD COLUMN strength_rating TINYINT UNSIGNED NOT NULL DEFAULT 35, ADD COLUMN reputation_rating TINYINT UNSIGNED NOT NULL DEFAULT 20;
CREATE TABLE game_settings (setting_key VARCHAR(80) PRIMARY KEY, integer_value BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB;
INSERT INTO game_settings VALUES ('founding_price_kopecks',49900),('starter_wallet_kc',1000);
ALTER TABLE club_acquisitions ADD COLUMN quoted_price_kopecks BIGINT UNSIGNED NULL;
CREATE TABLE user_wallets (user_id BIGINT UNSIGNED PRIMARY KEY,balance_kc BIGINT UNSIGNED NOT NULL DEFAULT 0,FOREIGN KEY(user_id) REFERENCES users(id)) ENGINE=InnoDB;
CREATE TABLE wallet_entries (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,delta_kc BIGINT NOT NULL,reason VARCHAR(80) NOT NULL,reference_key VARCHAR(190) NOT NULL UNIQUE,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id)) ENGINE=InnoDB;
CREATE TABLE game_products (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,code VARCHAR(64) NOT NULL UNIQUE,name VARCHAR(120) NOT NULL,price_kc BIGINT UNSIGNED NOT NULL,active BOOLEAN NOT NULL DEFAULT TRUE) ENGINE=InnoDB;
CREATE TABLE game_purchases (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,product_id BIGINT UNSIGNED NOT NULL,price_kc BIGINT UNSIGNED NOT NULL,wallet_entry_id BIGINT UNSIGNED NOT NULL UNIQUE,FOREIGN KEY(user_id) REFERENCES users(id),FOREIGN KEY(product_id) REFERENCES game_products(id),FOREIGN KEY(wallet_entry_id) REFERENCES wallet_entries(id)) ENGINE=InnoDB;
-- Future backend: debit and inventory purchase in one transaction, lock wallet row, enforce sufficient balance and idempotency. No cash withdrawal.
