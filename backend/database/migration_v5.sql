-- Jeux à deux : le type de jeu devient une simple chaîne (plus besoin de modifier la base pour chaque nouveau jeu).
USE OGRINES;
ALTER TABLE games MODIFY type VARCHAR(20) NOT NULL;
