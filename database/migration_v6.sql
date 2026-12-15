-- Index pour accélérer la recherche d'un interlocuteur et le nettoyage des salons.
USE OGRINES;
ALTER TABLE queue ADD INDEX idx_q(kind,mode,joined_at);
ALTER TABLE rooms ADD INDEX idx_status(status);
