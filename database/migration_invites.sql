-- Pour une base déjà créée avec l'ancien schéma :
ALTER TABLE users MODIFY email VARCHAR(190) NULL, MODIFY password_hash VARCHAR(255) NULL, ADD COLUMN is_guest TINYINT NOT NULL DEFAULT 0;
