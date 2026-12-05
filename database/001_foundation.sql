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
CREATE TABLE national_paths (
 from_division_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
 to_division_id BIGINT UNSIGNED NOT NULL,
 FOREIGN KEY(from_division_id) REFERENCES divisions(id),
 FOREIGN KEY(to_division_id) REFERENCES divisions(id)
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
 name VARCHAR(80) NOT NULL, origin ENUM('ready','created') NOT NULL DEFAULT 'ready', locality VARCHAR(120) NOT NULL,
 color CHAR(7) NOT NULL, stadium_name VARCHAR(120) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE(region_id,name), FOREIGN KEY(owner_id) REFERENCES users(id), FOREIGN KEY(region_id) REFERENCES regions(id)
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
INSERT INTO divisions (region_id,level_no,code,name,active) VALUES (@dagestan,5,'dagestan-2','Вторая лига Дагестана',TRUE), (NULL,4,'russia-3','Третья лига России',FALSE), (NULL,3,'russia-2','Вторая лига России',FALSE), (NULL,2,'russia-1','Первая лига России',FALSE), (NULL,1,'russia-premier','Премьер-лига России',FALSE);
-- National levels are inactive until expansion. Fresh dedicated database only.
INSERT INTO seasons (season_no,status) VALUES (1,'planned');
SET @season=LAST_INSERT_ID();
INSERT INTO league_groups (division_id,season_id,group_no) SELECT id,@season,1 FROM divisions WHERE code='dagestan-2';
SET @group=LAST_INSERT_ID();
-- The published LFL 2026/27 names; no invented localities or official logo claims.
INSERT INTO clubs (owner_id,region_id,name,locality,color,stadium_name) VALUES
(NULL,@dagestan,'Горная','','#b6f66c',''),
(NULL,@dagestan,'Парк Хаус','','#b6f66c',''),
(NULL,@dagestan,'Мусабакат','','#b6f66c',''),
(NULL,@dagestan,'Дагкомп-Цумада','','#b6f66c',''),
(NULL,@dagestan,'Хнов','','#b6f66c',''),
(NULL,@dagestan,'ЮЦ «Профессионал»','','#b6f66c',''),
(NULL,@dagestan,'Космос','','#b6f66c',''),
(NULL,@dagestan,'Братское','','#b6f66c',''),
(NULL,@dagestan,'Southall United','','#b6f66c',''),
(NULL,@dagestan,'Oxford Team','','#b6f66c',''),
(NULL,@dagestan,'Бахру-Када-3','','#b6f66c',''),
(NULL,@dagestan,'Кутиша','','#b6f66c',''),
(NULL,@dagestan,'Ансалта','','#b6f66c',''),
(NULL,@dagestan,'Карабудахкент','','#b6f66c',''),
(NULL,@dagestan,'Сана-2','','#b6f66c',''),
(NULL,@dagestan,'Аманат','','#b6f66c','');
INSERT INTO league_members (group_id,season_id,club_id) SELECT @group,@season,id FROM clubs WHERE region_id=@dagestan;

-- Additional regions can be provisioned independently with their own level-5 division.
CREATE TABLE regional_cups (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, region_id BIGINT UNSIGNED NOT NULL, season_id BIGINT UNSIGNED NOT NULL,
 winner_club_id BIGINT UNSIGNED NULL, status ENUM('planned','active','completed') NOT NULL DEFAULT 'planned',
 UNIQUE(region_id,season_id), FOREIGN KEY(region_id) REFERENCES regions(id), FOREIGN KEY(season_id) REFERENCES seasons(id), FOREIGN KEY(winner_club_id) REFERENCES clubs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE cup_members (
 cup_id BIGINT UNSIGNED NOT NULL, club_id BIGINT UNSIGNED NOT NULL, PRIMARY KEY(cup_id,club_id),
 FOREIGN KEY(cup_id) REFERENCES regional_cups(id), FOREIGN KEY(club_id) REFERENCES clubs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE promotion_awards (
 season_id BIGINT UNSIGNED NOT NULL, region_id BIGINT UNSIGNED NOT NULL, club_id BIGINT UNSIGNED NOT NULL,
 target_division_id BIGINT UNSIGNED NOT NULL, qualification ENUM('league_winner','cup_winner','league_runner_up') NOT NULL,
 status ENUM('reserved','applied','cancelled') NOT NULL DEFAULT 'reserved',
 PRIMARY KEY(season_id,region_id,qualification), UNIQUE(season_id,club_id),
 FOREIGN KEY(season_id) REFERENCES seasons(id), FOREIGN KEY(region_id) REFERENCES regions(id), FOREIGN KEY(club_id) REFERENCES clubs(id), FOREIGN KEY(target_division_id) REFERENCES divisions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE club_acquisitions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, club_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
 mode ENUM('founding','acquisition') NOT NULL, status ENUM('requested','paid','completed','cancelled') NOT NULL DEFAULT 'requested',
 payment_reference VARCHAR(190) NULL UNIQUE, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(club_id) REFERENCES clubs(id), FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO regional_cups(region_id,season_id) VALUES(@dagestan,@season);
SET @cup=LAST_INSERT_ID();
INSERT INTO cup_members(cup_id,club_id) SELECT @cup,id FROM clubs WHERE region_id=@dagestan;
INSERT INTO national_paths(from_division_id,to_division_id) SELECT a.id,b.id FROM divisions a JOIN divisions b ON b.level_no=a.level_no-1 AND b.region_id IS NULL WHERE a.code IN ('dagestan-2','russia-3','russia-2','russia-1');
