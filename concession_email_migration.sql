-- À exécuter une seule fois sur la base existante `concession`.
-- Les commandes existantes sont conservées. Les commandes déjà confirmées
-- sont marquées comme notifiées afin d'éviter l'envoi d'un doublon.
USE concession;

ALTER TABLE commande
    ADD COLUMN confirmed_at DATETIME NULL DEFAULT NULL AFTER created_at,
    ADD COLUMN email_status ENUM('non_envoye', 'en_cours', 'envoye', 'echec')
        NOT NULL DEFAULT 'non_envoye' AFTER confirmed_at,
    ADD COLUMN email_last_error TEXT NULL AFTER email_status,
    ADD COLUMN email_sent_at DATETIME NULL DEFAULT NULL AFTER email_last_error,
    ADD COLUMN email_attempts INT UNSIGNED NOT NULL DEFAULT 0 AFTER email_sent_at;

UPDATE commande
SET email_status = 'envoye'
WHERE statut = 'confirmee';

ALTER TABLE ligne_commande
    ADD COLUMN marque VARCHAR(50) NULL AFTER voiture_code;

UPDATE ligne_commande l
JOIN voiture v ON v.code = l.voiture_code
JOIN marque m ON m.code = v.code_marque
SET l.marque = m.nom
WHERE l.marque IS NULL;
