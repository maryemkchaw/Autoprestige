<section class="container auth-page">
    <div class="row g-4 g-lg-5 align-items-center">
        <div class="col-lg-6">
            <div class="auth-aside auth-aside-admin">
                <span class="auth-kicker"><i class="bi bi-shield-check me-2"></i>ESPACE SÉCURISÉ</span>
                <h1>Votre concession, en un coup d’œil.</h1>
                <p>Gérez le catalogue et suivez les commandes depuis votre espace AutoPrestige.</p>
                <div class="auth-benefits">
                    <span><i class="bi bi-check-circle"></i> Tableau de bord et indicateurs</span>
                    <span><i class="bi bi-check-circle"></i> Gestion des véhicules</span>
                    <span><i class="bi bi-check-circle"></i> Suivi des commandes clients</span>
                </div>
                <a class="auth-back-link" href="index.php"><i class="bi bi-arrow-left me-2"></i>Retour au catalogue</a>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="auth-card">
                <div class="auth-card-heading">
                    <span class="auth-card-icon"><i class="bi bi-person-lock"></i></span>
                    <div>
                        <span class="auth-eyebrow">ADMINISTRATION</span>
                        <h2>Connexion admin</h2>
                        <p>Connectez-vous pour accéder à la gestion du site.</p>
                    </div>
                </div>

                <?php if ($erreur): ?>
                    <div class="alert alert-danger py-2" role="alert"><?= e($erreur) ?></div>
                <?php endif; ?>

                <form action="index.php?controller=auth&action=login" method="post">
                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                    <div class="mb-3">
                        <label for="admin-login" class="form-label">Identifiant</label>
                        <div class="input-group auth-input">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input id="admin-login" type="text" name="login" class="form-control"
                                   autocomplete="username" required autofocus>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="admin-password" class="form-label">Mot de passe</label>
                        <div class="input-group auth-input">
                            <span class="input-group-text"><i class="bi bi-key"></i></span>
                            <input id="admin-password" type="password" name="password" class="form-control"
                                   autocomplete="current-password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-accent auth-submit">
                        Ouvrir mon espace <i class="bi bi-arrow-right ms-2"></i>
                    </button>
                </form>
                <p class="auth-switch mb-0">Vous êtes client ?
                    <a href="index.php?controller=auth&action=connexion">Connexion client</a>
                </p>
            </div>
        </div>
    </div>
</section>
