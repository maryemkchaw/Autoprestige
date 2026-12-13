<section class="container auth-page">
    <div class="row g-4 g-lg-5 align-items-center">
        <div class="col-lg-6">
            <div class="auth-aside">
                <span class="auth-kicker"><i class="bi bi-person-check me-2"></i>VOTRE ESPACE CLIENT</span>
                <h1>Retrouvez vos commandes en toute simplicité.</h1>
                <p>Connectez-vous pour suivre vos demandes et retrouver les informations de vos véhicules sélectionnés.</p>
                <div class="auth-benefits">
                    <span><i class="bi bi-check-circle"></i> Historique de vos commandes</span>
                    <span><i class="bi bi-check-circle"></i> Mises à jour de leur statut</span>
                    <span><i class="bi bi-check-circle"></i> Contact direct avec la concession</span>
                </div>
                <a class="auth-back-link" href="index.php"><i class="bi bi-arrow-left me-2"></i>Retour au catalogue</a>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="auth-card">
                <div class="auth-card-heading">
                    <span class="auth-card-icon"><i class="bi bi-person"></i></span>
                    <div>
                        <span class="auth-eyebrow">BON RETOUR</span>
                        <h2>Connexion client</h2>
                        <p>Accédez à votre espace personnel.</p>
                    </div>
                </div>

                <?php if ($info !== null): ?>
                    <div class="alert alert-info py-2" role="status"><?= e($info) ?></div>
                <?php endif; ?>
                <?php if ($erreur !== null): ?>
                    <div class="alert alert-danger py-2" role="alert"><?= e($erreur) ?></div>
                <?php endif; ?>

                <form action="index.php?controller=auth&action=connexion" method="post">
                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse e-mail</label>
                        <div class="input-group auth-input">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input id="email" type="email" name="email" class="form-control"
                                   value="<?= e($email) ?>" autocomplete="email" required autofocus>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Mot de passe</label>
                        <div class="input-group auth-input">
                            <span class="input-group-text"><i class="bi bi-key"></i></span>
                            <input id="password" type="password" name="password" class="form-control"
                                   autocomplete="current-password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-accent auth-submit">
                        Se connecter <i class="bi bi-arrow-right ms-2"></i>
                    </button>
                </form>
                <p class="auth-switch mb-0">Pas encore de compte ?
                    <a href="index.php?controller=auth&action=inscription">Créer un compte</a>
                </p>
            </div>
        </div>
    </div>
</section>
