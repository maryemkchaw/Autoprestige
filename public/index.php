<?php
require '../app/init.php';

// 1. Lire la route demandée (valeurs par défaut si absentes)
$controllerName = isset($_GET['controller']) ? $_GET['controller'] : 'voiture';
$action = isset($_GET['action']) ? $_GET['action'] : 'index';

// 2. Liste blanche : nom dans l'URL => classe du contrôleur
$controllers = [
    'voiture' => 'VoitureController',
    'auth'    => 'AuthController',
    'commande' => 'CommandeController',
    'admin'   => 'AdminController',
    'chatbot' => 'ChatbotController',
];

// 3. Vérifier que le contrôleur et l'action existent
if (!isset($controllers[$controllerName])) {
    http_response_code(404);
    exit('Page introuvable');
}
$className  = $controllers[$controllerName];
$controller = new $className();

if (!is_callable([$controller, $action])) {
    http_response_code(404);
    exit('Page introuvable');
}

// 4. Exécuter l'action demandée
$controller->$action();
