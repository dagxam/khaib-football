-- Proposed MySQL 8 / InnoDB foundation. Not deployed or executed yet.
CREATE TABLE regions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 country_code CHAR(2) NOT NULL, name VARCHAR(120) NOT NULL,
 UNIQUE(country_code,name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE divisions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 region_id BIGINT UNSIGNED NULL, level_no TINYINT UNSIGNED NOT NULL,
 code VARCHAR(64) NOT NULL UNIQUE, name VARCHAR(150) NOT NULL,
 active BOOLEAN NOT NULL DEFAULT FALSE,
 FOREIGN KEY (region_id) REFERENCES regions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 email VARCHAR(254) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
 role ENUM('player','admin') NOT NULL DEFAULT 'player',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE clubs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 owner_id BIGINT UNSIGNED NULL UNIQUE, region_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(80) NOT NULL, locality VARCHAR(120) NOT NULL,
 color CHAR(7) NOT NULL, stadium_name VARCHAR(120) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(owner_id) REFERENCES users(id), FOREIGN KEY(region_id) REFERENCES regions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE seasons (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, season_no INT UNSIGNED NOT NULL UNIQUE,
 status ENUM('planned','active','completed') NOT NULL DEFAULT 'planned',
 starts_at DATETIME NULL, ends_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE league_groups (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, division_id BIGINT UNSIGNED NOT NULL,
 season_id BIGINT UNSIGNED NOT NULL, group_no SMALLINT UNSIGNED NOT NULL DEFAULT 1,
 UNIQUE(division_id,season_id,group_no), UNIQUE(id,season_id),
 FOREIGN KEY(division_id) REFERENCES divisions(id), FOREIGN KEY(season_id) REFERENCES seasons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE league_members (
 group_id BIGINT UNSIGNED NOT NULL, season_id BIGINT UNSIGNED NOT NULL, club_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(group_id,club_id), UNIQUE(season_id,club_id),
 FOREIGN KEY(group_id,season_id) REFERENCES league_groups(id,season_id), FOREIGN KEY(club_id) REFERENCES clubs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO regions (country_code,name) VALUES ('RU','Дагестан');
SET @dagestan = LAST_INSERT_ID();
INSERT INTO divisions (region_id,level_no,code,name,active) VALUES
(@dagestan,9,'dagestan-2','Вторая лига Дагестана',TRUE),
(@dagestan,8,'dagestan-1','Первая лига Дагестана',FALSE),
(@dagestan,7,'dagestan-premier','Премьер-лига Дагестана',FALSE),
(@dagestan,6,'dagestan-super','Суперлига Дагестана',FALSE),
(NULL,5,'russia-3','Третья лига России',FALSE),
(NULL,4,'russia-2b','Вторая лига Б',FALSE),
(NULL,3,'russia-2a','Вторая лига А',FALSE),
(NULL,2,'russia-1','Первая лига России',FALSE),
(NULL,1,'russia-premier','Российская Премьер-лига',FALSE);
