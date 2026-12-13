# AutoPrestige

Application web PHP pour une concession automobile. Le projet permet aux visiteurs de parcourir un catalogue, comparer des véhicules, gérer des favoris, constituer un panier et envoyer une demande de commande. Il propose aussi un espace client, un espace administrateur, des avis, des statistiques commerciales, un chatbot et des notifications par e-mail.

Projet réalisé dans le cadre du module **Techniques et Langages Internet 2** au **GI2 / ENIS**.

## Sommaire

- [Présentation](#présentation)
- [Fonctionnalités](#fonctionnalités)
- [Architecture technique](#architecture-technique)
- [Technologies utilisées](#technologies-utilisées)
- [Structure du projet](#structure-du-projet)
- [Installation sous WampServer](#installation-sous-wampserver)
- [Compte administrateur](#compte-administrateur)
- [Base de données](#base-de-données)
- [Catalogue et AJAX](#catalogue-et-ajax)
- [Espace client](#espace-client)
- [Commandes](#commandes)
- [Avis et évaluations](#avis-et-évaluations)
- [E-mail professionnel](#e-mail-professionnel)
- [Chatbot](#chatbot)
- [Sécurité](#sécurité)
- [Scripts de démonstration](#scripts-de-démonstration)
- [Correspondance avec les notions du cours](#correspondance-avec-les-notions-du-cours)
- [Dépannage](#dépannage)
- [Limites actuelles](#limites-actuelles)

## Présentation

AutoPrestige présente une concession automobile moderne avec une identité visuelle rouge et bleu foncé.

Le site couvre trois parcours principaux :

1. **Visiteur** : consulter le catalogue, filtrer les véhicules, afficher les détails, gérer les favoris et préparer un panier.
2. **Client** : créer un compte, se connecter, passer une commande, consulter son historique et noter les véhicules achetés.
3. **Administrateur** : gérer le catalogue, les commandes, les stocks, les remises, les ventes, les avis et les statistiques.

## Fonctionnalités

### Catalogue visiteur

- Affichage des véhicules sous forme de cartes.
- Filtre par marque.
- Recherche par modèle ou désignation.
- Actualisation instantanée par AJAX.
- Compteur des résultats.
- Galerie photo sur chaque fiche véhicule.
- Prix normal, prix remisé et pourcentage de remise.
- Année, kilométrage, carburant, description et stock.
- Boutons Favoris, Panier et Détails.

### Favoris

- Ajout et retrait d’un favori par bouton cœur.
- Compteur dans la barre de navigation.
- Page dédiée listant tous les favoris.
- Suppression individuelle ou vidage complet.
- Stockage dans `$_SESSION['favoris']`.

### Panier

- Ajout de plusieurs véhicules.
- Consultation du total.
- Retrait individuel.
- Vidage complet.
- Redirection vers la connexion pour un client non connecté.
- Création d’une demande de commande après connexion.

### Compte client

- Inscription avec nom, adresse e-mail et mot de passe.
- Affichage du nom dans la barre de navigation.
- Connexion et déconnexion.
- Mot de passe haché avec `password_hash()`.
- Vérification avec `password_verify()`.
- Protection des formulaires avec un jeton CSRF.
- Historique complet des commandes.
- Page détaillée pour chaque commande.

### Commandes client

- Statut `en_attente`, `confirmee` ou `annulee`.
- Numéro de commande.
- Date de création.
- Nombre d’articles.
- Montant total.
- Liste détaillée des véhicules.
- État de confirmation.

### Avis

- Note de 1 à 5 sur un véhicule acheté.
- Commentaire sur un véhicule.
- Modification possible de son avis.
- Évaluation globale du site.
- Affichage de la moyenne des avis.
- Affichage des avis sur les fiches véhicules.

Un avis produit est uniquement accessible pour un véhicule appartenant à une commande confirmée du même client.

### Administration

- Tableau de bord commercial.
- Nombre de véhicules.
- Nombre de clients.
- Nombre de commandes.
- Commandes en attente.
- Quantité de véhicules vendus.
- Chiffre d’affaires arrondi en milliers.
- Note globale du site.
- Dernières commandes.
- Ajout, modification et suppression des véhicules.
- Gestion du stock.
- Gestion des remises.
- Gestion du statut des commandes.
- Suivi des e-mails.
- Relance d’un e-mail échoué.
- Quantité vendue par produit.
- Tendance du produit.
- Note moyenne du produit.
- Classement des produits.

### Chatbot

- Assistant accessible depuis toutes les pages.
- Réponses locales sur les véhicules, prix et marques.
- Suivi des commandes pour un client connecté.
- Questions générales via Gemini lorsque configuré.
- Limitation à 12 requêtes par minute et par session.

## Architecture technique

Le projet suit une architecture **MVC** :

- **Modèle** : requêtes SQL, règles d’accès aux données et méthodes métier.
- **Vue** : fichiers PHP servant à afficher les données.
- **Contrôleur** : réception des requêtes GET/POST, appels aux modèles et choix de la vue.

Toutes les requêtes publiques passent par le contrôleur frontal [public/index.php](public/index.php). Celui-ci utilise une liste blanche pour empêcher l’appel de contrôleurs non autorisés.

### Connexion à la base

La classe [app/Database.php](app/Database.php) applique le patron Singleton :

```php
$pdo = Database::getInstance()->getConnection();
```

Les paramètres sont centralisés dans [config/config.php](config/config.php). Les requêtes sont préparées avec PDO pour réduire les risques d’injection SQL.

### Modèles principaux

- `Model` : opérations CRUD communes.
- `VoitureModel` : filtrage, fiches, stock, remises et statistiques.
- `MarqueModel` : marques disponibles.
- `ClientModel` : inscriptions et authentification client.
- `CommandeModel` : création, historique, statut et statistiques des commandes.
- `AvisModel` : avis produits et avis du site.
- `AdminModel` : authentification administrateur.

### Contrôleurs principaux

- `VoitureController`
- `AuthController`
- `CommandeController`
- `AdminController`
- `ChatbotController`

## Technologies utilisées

- PHP 8
- MySQL ou MariaDB
- PDO
- Architecture MVC
- Sessions PHP
- JavaScript ES6
- Fetch API
- AJAX
- Bootstrap 5
- Bootstrap Icons
- HTML5
- CSS3
- PHPMailer
- Gmail SMTP
- Google Gemini API
- WampServer

## Structure du projet

```text
concession_auto_last/
├── app/
│   ├── Controllers/
│   │   ├── AdminController.php
│   │   ├── AuthController.php
│   │   ├── ChatbotController.php
│   │   ├── CommandeController.php
│   │   ├── Controller.php
│   │   └── VoitureController.php
│   ├── Models/
│   │   ├── AdminModel.php
│   │   ├── AvisModel.php
│   │   ├── ClientModel.php
│   │   ├── CommandeModel.php
│   │   ├── MarqueModel.php
│   │   ├── Model.php
│   │   └── VoitureModel.php
│   ├── Services/
│   │   ├── CommandeMailer.php
│   │   └── GeminiChatService.php
│   ├── Views/
│   │   ├── admin/
│   │   ├── auth/
│   │   ├── commandes/
│   │   ├── layouts/
│   │   └── voitures/
│   ├── Database.php
│   └── init.php
├── config/
│   ├── config.php
│   ├── mail.php
│   ├── mail.local.example.php
│   └── gemini.local.example.php
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── img/cars/
│   │   ├── js/
│   │   └── bootstrap/
│   └── index.php
├── concession.sql
├── concession_migration.sql
├── composer.json
└── README.md
```

## Installation sous WampServer

### 1. Copier le projet

Placer le dossier dans :

```text
C:\wamp64\www\concession_auto_last
```

### 2. Démarrer WampServer

Vérifier que l’icône Apache/MySQL est verte.

### 3. Importer la base

Ouvrir phpMyAdmin :

```text
http://localhost/phpmyadmin
```

Créer ou importer directement la base avec [concession.sql](concession.sql).

Pour une installation existante, importer aussi [concession_migration.sql](concession_migration.sql).

Le script SQL crée les tables, les marques, les véhicules, les comptes nécessaires et les tables d’avis.

### 4. Configurer la connexion

Modifier seulement si nécessaire [config/config.php](config/config.php) :

```php
const DB_HOST    = 'localhost';
const DB_PORT    = '3306';
const DB_NAME    = 'concession';
const DB_USER    = 'root';
const DB_PASS    = '';
const DB_CHARSET = 'utf8mb4';
```

Si WAMP utilise MariaDB, le port est généralement `3307`.

### 5. Installer les dépendances

Le dossier `vendor` peut être déjà présent. Sinon, depuis le dossier du projet :

```powershell
composer install
```

### 6. Ouvrir le site

```text
http://localhost/concession_auto_last/public/index.php
```

Ne pas ouvrir les fichiers PHP directement hors du dossier `public`, car toutes les demandes doivent passer par le contrôleur frontal.

## Compte administrateur

Ouvrir :

```text
http://localhost/concession_auto_last/public/index.php?controller=auth&action=login
```

Identifiants de démonstration :

```text
Login : admin
Mot de passe : admin123
```

Le compte administrateur est distinct des comptes clients.

## Base de données

### Tables principales

| Table | Rôle |
|---|---|
| `marque` | Marques des véhicules |
| `voiture` | Informations, prix, stock, remises et images |
| `client` | Comptes clients |
| `admin` | Compte administrateur |
| `commande` | Commandes et statuts |
| `ligne_commande` | Véhicules contenus dans une commande |
| `avis_voiture` | Notes et commentaires des véhicules |
| `avis_site` | Évaluation globale du site |

### Relations principales

- Une marque possède plusieurs voitures.
- Un client possède plusieurs commandes.
- Une commande contient plusieurs lignes.
- Une ligne référence une voiture.
- Une commande appartient à un client.
- Un avis véhicule appartient à un client et à une voiture.
- Un avis global appartient à un client.

## Catalogue et AJAX

Le catalogue utilise JavaScript et `fetch` :

```javascript
fetch("index.php?controller=voiture&action=liste&marque=4&q=")
    .then(response => response.json())
    .then(voitures => afficherVoitures(voitures));
```

Le contrôleur reçoit les filtres, appelle `VoitureModel::filtrer()` et renvoie un tableau JSON.

Dans le navigateur, l’onglet **Réseau** de l’inspecteur permet de vérifier la requête `liste`.

## Espace client

Le client peut :

1. créer un compte ;
2. se connecter ;
3. afficher son nom dans la barre de navigation ;
4. consulter ses favoris ;
5. consulter son panier ;
6. passer une commande ;
7. consulter toutes ses commandes ;
8. ouvrir le détail d’une commande ;
9. noter une voiture achetée ;
10. évaluer le site.

## Commandes

Une commande est créée à partir du panier d’un client connecté.

Lorsqu’elle est confirmée par l’administrateur :

- son statut devient `confirmee` ;
- sa date de confirmation est enregistrée ;
- elle participe au chiffre d’affaires ;
- le véhicule devient éligible aux statistiques de vente ;
- l’e-mail de confirmation est envoyé ;
- le client peut laisser son avis.

Les lignes de commande conservent également la désignation, le prix, l’image et la marque au moment de l’achat.

## Avis et évaluations

Les notes sont comprises entre 1 et 5.

Pour noter une voiture :

1. la commande doit être confirmée ;
2. la voiture doit appartenir à cette commande ;
3. le client doit être connecté.

Pour évaluer le site :

1. le client doit être connecté ;
2. une seule évaluation globale peut être enregistrée par compte ;
3. une note et un commentaire peuvent être envoyés.

## E-mail professionnel

La confirmation utilise **PHPMailer** avec Gmail SMTP.

L’e-mail contient :

- le nom du client ;
- le numéro de la commande ;
- la date de confirmation ;
- les véhicules concernés ;
- le prix total ;
- les prochaines étapes ;
- les coordonnées du service ;
- une version HTML ;
- une version texte.

### Configuration locale Gmail

1. Copier [config/mail.local.example.php](config/mail.local.example.php) vers `config/mail.local.php`.
2. Renseigner les informations Gmail.
3. Utiliser un mot de passe d’application Gmail, pas le mot de passe habituel du compte.

Exemple de structure :

```php
<?php

return [
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'username'   => 'adresse@gmail.com',
    'password'   => 'mot-de-passe-dapplication',
    'from_email' => 'adresse@gmail.com',
    'from_name'  => 'AutoPrestige',
];
```

Le fichier `config/mail.local.php` est exclu de Git.

Les variables d’environnement suivantes sont également prises en charge :

- `AUTOPRESTIGE_SMTP_HOST`
- `AUTOPRESTIGE_SMTP_PORT`
- `AUTOPRESTIGE_SMTP_USERNAME`
- `AUTOPRESTIGE_SMTP_PASSWORD`
- `AUTOPRESTIGE_SMTP_FROM_EMAIL`
- `AUTOPRESTIGE_SMTP_FROM_NAME`

## Chatbot

Le chatbot peut répondre à des questions sur :

- les véhicules ;
- les marques ;
- les prix ;
- le panier ;
- les favoris ;
- les commandes ;
- les informations générales du site.

Pour activer Gemini :

1. Copier [config/gemini.local.example.php](config/gemini.local.example.php) vers `config/gemini.local.php`.
2. Ajouter une clé API personnelle.
3. Ne pas publier cette clé.

Le fichier `config/gemini.local.php` est exclu de Git.

## Sécurité

Les principales mesures mises en œuvre sont :

- requêtes SQL préparées avec PDO ;
- mots de passe hachés ;
- jetons CSRF ;
- séparation des sessions client et administrateur ;
- liste blanche des contrôleurs ;
- contrôle des méthodes POST ;
- vérification des droits administrateur ;
- vérification du client connecté ;
- échappement HTML avec `e()` ;
- échappement JavaScript contre les injections XSS ;
- validation des numéros, prix, années, remises et stocks ;
- validation des noms de fichiers images ;
- configuration SMTP externe ignorée par Git ;
- clés Gemini exclues du dépôt ;
- dossiers applicatifs protégés contre l’accès direct.

## Scripts de démonstration

### Démontrer le catalogue

1. Ouvrir la page d’accueil.
2. Filtrer par marque.
3. Rechercher un modèle.
4. Observer la mise à jour AJAX.
5. Ouvrir une fiche véhicule.
6. Utiliser la galerie photo.
7. Montrer une remise.

### Démontrer les favoris

1. Ajouter plusieurs véhicules aux favoris.
2. Vérifier le compteur.
3. Ouvrir la page Favoris.
4. Retirer une voiture.
5. Vider les favoris.

### Démontrer le panier

1. Ajouter plusieurs véhicules au panier.
2. Vérifier le total.
3. Retirer un véhicule.
4. Se connecter.
5. Envoyer une demande de commande.

### Démontrer un compte client

1. Cliquer sur **Créer un compte**.
2. Saisir un nom, un e-mail et un mot de passe.
3. Vérifier l’affichage du nom après inscription.
4. Se déconnecter.
5. Se reconnecter.
6. Ouvrir **Mes commandes**.
7. Ouvrir le détail d’une commande.
8. Évaluer le site.

### Démontrer un compte administrateur

1. Se connecter avec `admin` et `admin123`.
2. Afficher le tableau de bord.
3. Consulter les statistiques.
4. Ajouter ou modifier un véhicule.
5. Modifier son prix, son stock ou sa remise.
6. Ouvrir la gestion des commandes.
7. Confirmer une commande.
8. Vérifier le statut de l’e-mail.
9. Consulter les ventes et les avis.

### Tester les erreurs

- Adresse e-mail déjà utilisée.
- Mot de passe trop court.
- Confirmation différente du mot de passe.
- Mauvais mot de passe client.
- Mauvais identifiant administrateur.
- Prix négatif.
- Année invalide.
- Nom d’image invalide.
- Accès à une action administrateur sans être connecté.
- Ajout d’une commande sans client connecté.

## Correspondance avec les notions du cours

| Notion | Implémentation |
|---|---|
| POO | Classes, héritage, classes abstraites |
| Singleton | Classe `Database` |
| Classe abstraite | Classe `Model` |
| CRUD | Création, lecture, modification et suppression |
| Héritage | Les modèles héritent de `Model` |
| MVC | Contrôleurs, modèles et vues séparés |
| Contrôleur frontal | `public/index.php` |
| Liste blanche | Contrôleurs autorisés uniquement |
| PDO | Connexion centralisée |
| Requêtes préparées | Protection contre les injections SQL |
| Sessions | Client, admin, panier, favoris, CSRF |
| AJAX | Fetch API et réponses JSON |
| JavaScript | Recherche dynamique et galerie |
| Formulaires | Inscription, connexion, produits, commandes |
| Hachage | `password_hash()` et `password_verify()` |
| CSRF | Jetons dans les formulaires sensibles |
| E-mail | PHPMailer et Gmail SMTP |
| Interface responsive | Bootstrap 5 |

## Dépannage

### Page blanche

- Vérifier que Apache et MySQL sont démarrés.
- Vérifier que le dossier est dans `C:\wamp64\www`.
- Vérifier les erreurs PHP dans les journaux Apache.

### Erreur de connexion à la base

- Vérifier `DB_NAME`, `DB_USER`, `DB_PASS` et `DB_PORT`.
- Pour MySQL, utiliser le port `3306`.
- Pour MariaDB, utiliser souvent le port `3307`.
- Réimporter [concession.sql](concession.sql).

### Images cassées

Les images doivent être placées dans `public/assets/img/cars/`.

Leur nom doit être écrit dans le champ Image lors de l’ajout ou de la modification du véhicule.

Exemple :

```text
volkswagen-golf.jpg
```

### E-mail non envoyé

- Vérifier `config/mail.local.php`.
- Utiliser un mot de passe d’application Gmail.
- Vérifier STARTTLS, le port 587 et les certificats PHP.
- Vérifier les journaux Apache/PHP.

### Chatbot indisponible

- Vérifier `config/gemini.local.php`.
- Vérifier l’activation de cURL et OpenSSL.
- Vérifier la clé API Gemini.

## Limites actuelles

- Le paiement en ligne n’est pas encore intégré.
- La réservation physique dépend du contact avec la concession.
- Le stock n’est pas décrémenté automatiquement après chaque commande.
- Les images sont locales et non téléversées depuis un formulaire.
- Les comptes administrateur ne sont pas créés depuis une inscription publique.
- Les données analytiques sont basées sur les commandes confirmées présentes dans la base.

## Auteur

Projet AutoPrestige réalisé dans le cadre du module Techniques et Langages Internet 2.
