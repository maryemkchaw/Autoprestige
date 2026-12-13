<?php
// Fichier d'initialisation, inclus en premier par le contrôleur frontal (public/index.php).
// Les chemins sont relatifs à public/ : toutes les requêtes passent par public/index.php.

// 1. Paramètres : la classe Config est dans config.php
require_once '../config/config.php';
require_once '../vendor/autoload.php';

// 2. Chargement automatique des classes (autoloading)
//    PHP appelle cette fonction quand il rencontre une classe inconnue.
function autoload(string $className): void
{
    // Dossiers où chercher (chemins relatifs à public/)
    $folders = ['../app/', '../app/Models/', '../app/Controllers/', '../app/Services/'];
    foreach ($folders as $folder) {
        $file = $folder . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
}
spl_autoload_register('autoload');

// 3. Sessions : nécessaires pour l'authentification de l'administrateur
session_start();

// 4. Fonction utilitaire : protège l'affichage contre les failles XSS
function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_is_valid($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}
