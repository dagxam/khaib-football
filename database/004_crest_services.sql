-- Proposed settings for future authenticated administration; not executed.
INSERT INTO game_settings(setting_key,integer_value) VALUES ('crest_change_standard_kc',100),('crest_change_upload_kc',300);
CREATE TABLE club_crest_assets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 club_id BIGINT UNSIGNED NOT NULL,
 kind ENUM('official','custom') NOT NULL,
 storage_key VARCHAR(255) NOT NULL,
 source_url VARCHAR(1024) NULL,
 verified_at DATETIME NULL,
 moderation_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 FOREIGN KEY(club_id) REFERENCES clubs(id)
) ENGINE=InnoDB;
CREATE TABLE crest_change_orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 club_id BIGINT UNSIGNED NOT NULL,user_id BIGINT UNSIGNED NOT NULL,
 mode ENUM('standard','upload') NOT NULL,price_kc BIGINT UNSIGNED NOT NULL,
 wallet_entry_id BIGINT UNSIGNED NOT NULL UNIQUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(club_id) REFERENCES clubs(id),FOREIGN KEY(user_id) REFERENCES users(id),FOREIGN KEY(wallet_entry_id) REFERENCES wallet_entries(id)
) ENGINE=InnoDB;
-- Production requires verified ownership and atomic debit, upload validation/re-encoding, moderation,
-- permissions for administrator settings and approved original crest files. No public admin UI before authentication.
