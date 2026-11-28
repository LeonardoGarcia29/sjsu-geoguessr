-- SJSU Campus GeoGuessr - MySQL schema and seed data
-- Run this against an EXISTING database (it does not create one):
--   Class server: open the team database (dbruxuxlp8lvgt) in MySQL Workbench and run this file.
--   Local:        mysql -u root -p -e "CREATE DATABASE sjsu_geoguessr CHARACTER SET utf8mb4"
--                 mysql -u root -p sjsu_geoguessr < database/schema.sql
-- WARNING: drops and recreates all tables, deleting existing accounts and games.

DROP TABLE IF EXISTS rounds;
DROP TABLE IF EXISTS games;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS users;

-- Registered players
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(20)  NOT NULL,
  email         VARCHAR(255) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME     NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Campus locations that can be chosen as round answers
CREATE TABLE locations (
  id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name      VARCHAR(100)  NOT NULL,
  latitude  DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_locations_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per game a player starts
CREATE TABLE games (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  status        ENUM('in_progress','finished','abandoned') NOT NULL DEFAULT 'in_progress',
  total_score   INT UNSIGNED NOT NULL DEFAULT 0,
  rounds_played TINYINT UNSIGNED NOT NULL DEFAULT 0,
  started_at    DATETIME NOT NULL,
  finished_at   DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_games_user_status (user_id, status),
  KEY idx_games_status_score (status, total_score),
  CONSTRAINT fk_games_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per round inside a game; guess columns stay NULL until the player guesses
CREATE TABLE rounds (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  game_id      INT UNSIGNED NOT NULL,
  round_number TINYINT UNSIGNED NOT NULL,
  location_id  INT UNSIGNED NOT NULL,
  guess_lat    DECIMAL(10,7) NULL,
  guess_lng    DECIMAL(10,7) NULL,
  distance_ft  INT UNSIGNED NULL,
  score        INT UNSIGNED NULL,
  started_at   DATETIME NOT NULL,
  guessed_at   DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rounds_game_number (game_id, round_number),
  UNIQUE KEY uq_rounds_game_location (game_id, location_id),
  CONSTRAINT fk_rounds_game FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE,
  CONSTRAINT fk_rounds_location FOREIGN KEY (location_id) REFERENCES locations (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: SJSU campus locations
INSERT INTO locations (name, latitude, longitude) VALUES
('Industrial Studies',                         37.3377352, -121.8802237),
('Boccardo Business Center',                   37.3365544, -121.8795263),
('Charles W. Davidson College of Engineering', 37.3370018, -121.8820888),
('Clark Hall',                                 37.3360264, -121.8828776),
('Dr. MLK Jr Library',                         37.3355316, -121.8855062),
('Science Building',                           37.3352117, -121.8852702),
('Washington Square Hall',                     37.3341999, -121.8841728),
('Yoshihiro Uchida Hall',                      37.3335518, -121.8839695),
('Interdisciplinary Science Building',         37.3331454, -121.8831290),
('Duncan Hall',                                37.3323478, -121.8818898),
('SJSU Student Wellness Center',               37.3349972, -121.8812612),
('Student Union',                              37.3361732, -121.8813237),
('Administration Building',                    37.3368345, -121.8827716),
('Dudley Moorhead Hall',                       37.3362705, -121.8840413),
('Hugh Gillis Hall',                           37.3360100, -121.8844990),
('Morris Dailey Auditorium',                   37.3352622, -121.8832558),
('Dwight Bentel Hall',                         37.3350266, -121.8826592),
('Spartan Complex Building',                   37.3341425, -121.8827108),
('MacQuarrie Hall',                            37.3336327, -121.8818658),
('Sweeney Hall',                               37.3339853, -121.8810846),
('SJSU Police Department',                     37.3333036, -121.8808815),
('Music Building',                             37.3356278, -121.8808553),
('Art & Design Building',                      37.3359061, -121.8798774),
('SJSU Spartan Bookstore',                     37.3366214, -121.8802574),
('SJSU Resident Activity Center',              37.3350307, -121.8781350);
