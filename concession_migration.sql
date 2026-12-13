SET NAMES utf8mb4;
USE concession;

CREATE TABLE IF NOT EXISTS client (
    code       INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    email      VARCHAR(191) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE voiture
    ADD COLUMN IF NOT EXISTS remise_pct TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS stock INT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS image_secondaire VARCHAR(120) NULL,
    ADD COLUMN IF NOT EXISTS image_troisieme VARCHAR(120) NULL;

ALTER TABLE ligne_commande
    ADD COLUMN IF NOT EXISTS marque VARCHAR(50) NULL;

CREATE TABLE IF NOT EXISTS avis_voiture (
    code INT AUTO_INCREMENT PRIMARY KEY,
    voiture_code INT NOT NULL,
    client_code INT NOT NULL,
    note TINYINT UNSIGNED NOT NULL,
    commentaire TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY avis_unique (voiture_code, client_code),
    CONSTRAINT fk_avis_voiture FOREIGN KEY (voiture_code) REFERENCES voiture(code) ON DELETE CASCADE,
    CONSTRAINT fk_avis_client FOREIGN KEY (client_code) REFERENCES client(code) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS avis_site (
    code INT AUTO_INCREMENT PRIMARY KEY,
    client_code INT NOT NULL,
    note TINYINT UNSIGNED NOT NULL,
    commentaire TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY avis_site_unique (client_code),
    CONSTRAINT fk_avis_site_client FOREIGN KEY (client_code) REFERENCES client(code) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS commande (
    code        INT AUTO_INCREMENT PRIMARY KEY,
    client_code INT NOT NULL,
    total       INT NOT NULL,
    statut      ENUM('en_attente', 'confirmee', 'annulee') NOT NULL DEFAULT 'en_attente',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmed_at DATETIME NULL,
    email_status ENUM('non_envoye','en_cours','envoye','echec') NOT NULL DEFAULT 'non_envoye',
    email_last_error TEXT NULL,
    email_sent_at DATETIME NULL,
    email_attempts INT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_commande_client
        FOREIGN KEY (client_code) REFERENCES client(code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ligne_commande (
    code           INT AUTO_INCREMENT PRIMARY KEY,
    commande_code  INT NOT NULL,
    voiture_code   INT NULL,
    marque         VARCHAR(50) NULL,
    designation    VARCHAR(120) NOT NULL,
    prix           INT NOT NULL,
    image          VARCHAR(120) NOT NULL DEFAULT 'default.svg',
    CONSTRAINT fk_ligne_commande
        FOREIGN KEY (commande_code) REFERENCES commande(code) ON DELETE CASCADE,
    CONSTRAINT fk_ligne_voiture
        FOREIGN KEY (voiture_code) REFERENCES voiture(code) ON DELETE SET NULL
) ENGINE=InnoDB;
