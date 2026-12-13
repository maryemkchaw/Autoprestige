<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — AutoPrestige</title>
    <link rel="stylesheet" href="assets/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-auto fixed-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-speedometer2 text-accent"></i> Auto<span class="text-accent">Prestige</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link" href="index.php">Catalogue</a></li>
                <?php if (!$isAdmin): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?controller=voiture&action=panier">
                            <i class="bi bi-bag"></i> Panier
                            <span class="badge rounded-pill bg-danger"><?= e($panierCount) ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?controller=voiture&action=favoris">
                            <i class="bi bi-heart-fill"></i> Favoris
                            <span class="badge rounded-pill bg-danger favorite-nav-count"><?= e($favorisCount) ?></span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?controller=admin&action=dashboard">
                            <i class="bi bi-grid-1x2"></i> Tableau de bord
                        </a>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="index.php?controller=voiture&action=gestion">Véhicules</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php?controller=commande&action=gestion">Commandes</a></li>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm" href="index.php?controller=auth&action=logout">
                            <i class="bi bi-box-arrow-right"></i> Déconnexion
                        </a>
                    </li>
                <?php elseif (isset($client) && is_array($client)): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?= e($client['nom']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="index.php?controller=commande&action=mesCommandes">
                                <i class="bi bi-receipt me-2"></i>Mes commandes
                            </a></li>
                            <li><a class="dropdown-item" href="index.php?controller=voiture&action=favoris">
                                <i class="bi bi-heart me-2"></i>Mes favoris
                            </a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <form method="post" action="index.php?controller=auth&action=deconnexion">
                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                            <button type="submit" class="btn btn-outline-light btn-sm">
                                <i class="bi bi-box-arrow-right"></i> Déconnexion
                            </button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm" href="index.php?controller=auth&action=connexion">
                            <i class="bi bi-person"></i> Connexion
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-accent btn-sm" href="index.php?controller=auth&action=inscription">
                            Créer un compte
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (!$isAdmin): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?controller=auth&action=login">
                            Espace admin
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main>
