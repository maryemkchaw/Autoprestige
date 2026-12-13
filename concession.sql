-- Base de données du projet « AutoPrestige » (concession automobile)
-- À importer dans phpMyAdmin (onglet Importer) ou avec : mysql -u root < concession.sql

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS concession
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE concession;

DROP TABLE IF EXISTS ligne_commande;
DROP TABLE IF EXISTS avis_voiture;
DROP TABLE IF EXISTS avis_site;
DROP TABLE IF EXISTS commande;
DROP TABLE IF EXISTS client;
DROP TABLE IF EXISTS voiture;
DROP TABLE IF EXISTS marque;
DROP TABLE IF EXISTS admin;

CREATE TABLE marque (
    code INT AUTO_INCREMENT PRIMARY KEY,
    nom  VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE voiture (
    code        INT AUTO_INCREMENT PRIMARY KEY,
    designation VARCHAR(120) NOT NULL,
    annee       INT NOT NULL,
    prix        INT NOT NULL,
    kilometrage INT NOT NULL DEFAULT 0,
    carburant   VARCHAR(20) NOT NULL,
    image       VARCHAR(120) NOT NULL DEFAULT 'default.svg',
    description TEXT,
    remise_pct TINYINT UNSIGNED NOT NULL DEFAULT 0,
    stock INT UNSIGNED NOT NULL DEFAULT 1,
    image_secondaire VARCHAR(120) NULL,
    image_troisieme VARCHAR(120) NULL,
    code_marque INT NOT NULL,
    CONSTRAINT fk_voiture_marque
        FOREIGN KEY (code_marque) REFERENCES marque(code)
) ENGINE=InnoDB;

CREATE TABLE admin (
    code     INT AUTO_INCREMENT PRIMARY KEY,
    login    VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL      -- mot de passe haché (password_hash)
) ENGINE=InnoDB;

CREATE TABLE client (
    code       INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    email      VARCHAR(191) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE commande (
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

CREATE TABLE ligne_commande (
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

CREATE TABLE avis_voiture (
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

CREATE TABLE avis_site (
    code INT AUTO_INCREMENT PRIMARY KEY,
    client_code INT NOT NULL,
    note TINYINT UNSIGNED NOT NULL,
    commentaire TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY avis_site_unique (client_code),
    CONSTRAINT fk_avis_site_client FOREIGN KEY (client_code) REFERENCES client(code) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO marque (code, nom) VALUES
    (1, 'Peugeot'), (2, 'Renault'), (3, 'Volkswagen'),
    (4, 'BMW'), (5, 'Mercedes-Benz'), (6, 'Tesla');

INSERT INTO voiture (designation, annee, prix, kilometrage, carburant, image, description, code_marque) VALUES
 ('Peugeot 208 GT', 2023, 62900, 12000, 'Essence', 'peugeot-208.jpg', 'Citadine dynamique et connectée, écran tactile 10 pouces, aide au stationnement et finition GT soignée. Idéale pour la ville comme pour la route.', 1),
 ('Peugeot 3008 Allure', 2022, 118000, 28000, 'Diesel', 'peugeot-3008.jpg', 'SUV familial spacieux avec i-Cockpit, grand coffre et excellente tenue de route. Entretien suivi en concession.', 1),
 ('Renault Clio V', 2023, 54500, 9000, 'Essence', 'renault-clio.jpg', 'La polyvalente par excellence : sobre, confortable et très bien équipée (climatisation, régulateur, caméra de recul).', 2),
 ('Renault Captur', 2022, 79000, 21000, 'Hybride', 'renault-captur.jpg', 'SUV urbain hybride, faible consommation, banquette coulissante et grand écran multimédia.', 2),
 ('Volkswagen Golf 8', 2023, 98000, 15000, 'Essence', 'volkswagen-golf.jpg', 'Référence des compactes : finition premium, tableau de bord numérique et moteur souple et efficace.', 3),
 ('Volkswagen Tiguan', 2021, 135000, 42000, 'Diesel', 'volkswagen-tiguan.jpg', 'SUV confortable et robuste, transmission 4Motion, nombreuses aides à la conduite.', 3),
 ('BMW Série 3 320i', 2022, 189000, 31000, 'Essence', 'bmw-serie3.jpg', 'Berline sportive au comportement exemplaire, intérieur cuir, sièges chauffants et pack M Sport.', 4),
 ('BMW M4 Competition', 2023, 420000, 5000, 'Essence', 'bmw-m4.jpg', 'Coupé de caractère : 510 chevaux, boîte automatique 8 rapports, sonorité exceptionnelle. Pièce rare.', 4),
 ('Mercedes Classe C 200', 2022, 205000, 27000, 'Essence', 'mercedes-classe-c.jpg', 'Élégance et technologie : écran MBUX, éclairage d''ambiance, suspension confortable.', 5),
 ('Mercedes GLA 200', 2021, 168000, 36000, 'Diesel', 'mercedes-gla.jpg', 'SUV compact premium, position de conduite haute, finition AMG Line.', 5),
 ('Tesla Model 3', 2023, 215000, 14000, 'Électrique', 'tesla-model3.jpg', '100 % électrique, jusqu''à 500 km d''autonomie, pilotage au volant par écran central et mises à jour à distance.', 6),
 ('Tesla Model Y', 2023, 245000, 11000, 'Électrique', 'tesla-modely.jpg', 'SUV électrique spacieux, toit en verre panoramique, grand coffre et recharge rapide Supercharger.', 6);

INSERT INTO admin (login, password) VALUES ('admin', '$2y$10$eaYKYlsdQmB6TbexZy7moebdkxfocA8yNXAZPw45zB5ZfmAz6hQ6i');
