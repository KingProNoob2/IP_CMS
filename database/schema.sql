CREATE DATABASE IF NOT EXISTS `app_db`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `app_db`;

CREATE TABLE IF NOT EXISTS `novinky` (
  `uid`        CHAR(36)     NOT NULL,
  `title`      VARCHAR(255) NOT NULL,
  `subtitle`   VARCHAR(255) NOT NULL,
  `content`    TEXT         NOT NULL,
  `prilohy`    JSON         NULL,
  `timestamp`  DATETIME     NOT NULL,
  PRIMARY KEY (`uid`),
  KEY `idx_novinky_timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `zvirata` (
  `uid`            CHAR(36)       NOT NULL,
  `name`           VARCHAR(255)   NOT NULL,
  `content`        TEXT           NOT NULL,
  `price`          DECIMAL(10,2)  NOT NULL,
  `image`          VARCHAR(500)   NULL,
  `datum_pridani`  DATETIME       NOT NULL,
  `stav`           ENUM('available','reserved','sold') NOT NULL DEFAULT 'available',
  PRIMARY KEY (`uid`),
  KEY `idx_zvirata_stav` (`stav`),
  KEY `idx_zvirata_datum` (`datum_pridani`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
