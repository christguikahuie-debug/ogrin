-- Pour une base OGRINES déjà créée avec la version précédente :
USE OGRINES;
ALTER TABLE users ADD COLUMN sex ENUM('homme','femme') NULL, ADD COLUMN adult_ok TINYINT NOT NULL DEFAULT 0;
ALTER TABLE rooms ADD COLUMN kind ENUM('jeu','kouman','ame') NOT NULL DEFAULT 'kouman';
ALTER TABLE room_users ADD COLUMN typing_at DATETIME NULL;
DROP TABLE queue;
CREATE TABLE queue(user_id INT PRIMARY KEY, kind ENUM('jeu','kouman','ame') NOT NULL, mode ENUM('duel','trio') NOT NULL, sex ENUM('homme','femme') NULL, joined_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE reports(id INT AUTO_INCREMENT PRIMARY KEY, room_id INT NOT NULL, reporter_id INT NOT NULL, reported_id INT NOT NULL, snapshot MEDIUMTEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP);
