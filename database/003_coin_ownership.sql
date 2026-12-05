-- Proposed migration; not executed. Apply after 001 and 002.
-- Club prices in KC only; real money only for coin top-up.
DELETE FROM game_settings WHERE setting_key='founding_price_kopecks';
INSERT INTO game_settings(setting_key,integer_value) VALUES ('founding_price_kc',499),('club_reputation_kc_per_point',4),('club_strength_kc_per_point',5),('club_level_bonus_kc',200),('club_position_bonus_max_kc',300),('coin_payments_enabled',0);
ALTER TABLE clubs ADD COLUMN retired_at DATETIME NULL;
ALTER TABLE club_acquisitions ADD COLUMN quoted_price_kc BIGINT UNSIGNED NULL, ADD COLUMN wallet_entry_id BIGINT UNSIGNED NULL UNIQUE, ADD CONSTRAINT fk_acquisition_wallet FOREIGN KEY(wallet_entry_id) REFERENCES wallet_entries(id);
CREATE TABLE coin_packages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, coins BIGINT UNSIGNED NOT NULL, price_kopecks BIGINT UNSIGNED NOT NULL, enabled BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB;
INSERT INTO coin_packages(coins,price_kopecks,enabled) VALUES (500,19900,FALSE),(1000,34900,FALSE),(2500,79900,FALSE);
CREATE TABLE coin_topups (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,package_id BIGINT UNSIGNED NOT NULL,
 coins BIGINT UNSIGNED NOT NULL,price_kopecks BIGINT UNSIGNED NOT NULL,provider_reference VARCHAR(190) NULL UNIQUE,
 status ENUM('pending','paid','credited','cancelled') NOT NULL DEFAULT 'pending',wallet_entry_id BIGINT UNSIGNED NULL UNIQUE,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id),FOREIGN KEY(package_id) REFERENCES coin_packages(id),FOREIGN KEY(wallet_entry_id) REFERENCES wallet_entries(id)
) ENGINE=InnoDB;
CREATE TABLE club_replacements (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,season_id BIGINT UNSIGNED NOT NULL,group_id BIGINT UNSIGNED NOT NULL,
 old_club_id BIGINT UNSIGNED NOT NULL,new_club_id BIGINT UNSIGNED NOT NULL,wallet_entry_id BIGINT UNSIGNED NOT NULL UNIQUE,
 UNIQUE(season_id,old_club_id),UNIQUE(season_id,new_club_id),
 FOREIGN KEY(group_id,season_id) REFERENCES league_groups(id,season_id),
 FOREIGN KEY(old_club_id) REFERENCES clubs(id),FOREIGN KEY(new_club_id) REFERENCES clubs(id),
 FOREIGN KEY(wallet_entry_id) REFERENCES wallet_entries(id)
) ENGINE=InnoDB;
-- Backend transaction required: lock user/wallet, candidate league membership and AI club;
-- ensure no owner and season planned, reserve one slot, insert new club, debit KC once,
-- change league and cup membership, archive old AI club, record replacement; commit together.
-- Ready acquisition changes owner only and atomically debits KC. No ownership reset.
-- Top-up: trusted payment webhook + server-side amount/currency verification + unique provider reference;
-- credit once in same transaction. Never accept browser-reported payment success. Admin authorization required for package edits.
