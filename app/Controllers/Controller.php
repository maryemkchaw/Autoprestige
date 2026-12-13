<?php
// Classe mère de tous les contrôleurs : outils communs
abstract class Controller
{
    // Affiche une vue entre le header et le footer
    protected function render(string $view, array $data = []): void
    {
        $data['isAdmin'] = isset($_SESSION['admin']);   // utile à la barre de navigation
        $data['client'] = isset($_SESSION['client']) && is_array($_SESSION['client'])
            ? $_SESSION['client']
            : null;
        $data['panierCount'] = isset($_SESSION['panier']) && is_array($_SESSION['panier'])
            ? count($_SESSION['panier'])
            : 0;
        $data['favorisCount'] = isset($_SESSION['favoris']) && is_array($_SESSION['favoris'])
            ? count($_SESSION['favoris'])
            : 0;
        extract($data);   // ['voitures' => [...]] devient la variable $voitures
        require '../app/Views/layouts/header.php';
        require '../app/Views/' . $view . '.php';
        require '../app/Views/layouts/footer.php';
    }

    // Redirige vers une autre URL et arrête le script
    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    // Répond en JSON (utilisé par les actions appelées en AJAX)
    protected function json($donnees, int $statut = 200): void
    {
        http_response_code($statut);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($donnees);
        exit;
    }

    // Réserve une action à l'administrateur connecté
    protected function requireAdmin(): void
    {
        if (!isset($_SESSION['admin'])) {
            $this->redirect('index.php?controller=auth&action=login');
        }
        unset($_SESSION['client']);
    }

    protected function requireClient(): array
    {
        if (isset($_SESSION['admin'])) {
            $this->redirect('index.php?controller=admin&action=dashboard');
        }
        if (!isset($_SESSION['client']) || !is_array($_SESSION['client'])) {
            $this->redirect('index.php?controller=auth&action=connexion');
        }
        return $_SESSION['client'];
    }
}
