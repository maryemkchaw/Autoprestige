<section class="container auth-page">
    <div class="row g-4 g-lg-5 align-items-center">
        <div class="col-lg-5">
            <div class="auth-aside">
                <span class="auth-kicker"><i class="bi bi-stars me-2"></i>BIENVENUE CHEZ AUTOPRESTIGE</span>
                <h1>Créez votre espace client.</h1>
                <p>Quelques informations suffisent pour enregistrer une commande et en suivre l’évolution.</p>
                <div class="auth-benefits">
                    <span><i class="bi bi-check-circle"></i> Inscription gratuite</span>
                    <span><i class="bi bi-check-circle"></i> Suivi privé de vos demandes</span>
                    <span><i class="bi bi-check-circle"></i> Vos informations restent sur ce site</span>
                </div>
                <a class="auth-back-link" href="index.php"><i class="bi bi-arrow-left me-2"></i>Retour au catalogue</a>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="auth-card auth-card-register">
                <div class="auth-card-heading">
                    <span class="auth-card-icon"><i class="bi bi-person-plus"></i></span>
                    <div>
                        <span class="auth-eyebrow">PREMIÈRE VISITE</span>
                        <h2>Créer un compte</h2>
                        <p>Vos informations serviront au suivi de vos commandes.</p>
                    </div>
                </div>

                <?php if (count($erreurs) > 0): ?>
                    <div class="alert alert-danger py-2" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($erreurs as $erreur): ?>
                                <li><?= e($erreur) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="index.php?controller=auth&action=inscription" method="post">
                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom complet</label>
                        <div class="input-group auth-input">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input id="nom" type="text" name="nom" class="form-control" value="<?= e($nom) ?>"
                                   maxlength="100" autocomplete="name" required autofocus>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse e-mail</label>
                        <div class="input-group auth-input">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input id="email" type="email" name="email" class="form-control" value="<?= e($email) ?>"
                                   maxlength="191" autocomplete="email" required>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label">Mot de passe</label>
                            <div class="input-group auth-input">
                                <span class="input-group-text"><i class="bi bi-key"></i></span>
                                <input id="password" type="password" name="password" class="form-control"
                                       minlength="8" autocomplete="new-password" required>
                            </div>
                            <div class="form-text">8 caractères minimum.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="confirmation" class="form-label">Confirmer le mot de passe</label>
                            <div class="input-group auth-input">
                                <span class="input-group-text"><i class="bi bi-check2"></i></span>
                                <input id="confirmation" type="password" name="confirmation" class="form-control"
                                       minlength="8" autocomplete="new-password" required>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-accent auth-submit mt-4">
                        Créer mon compte <i class="bi bi-arrow-right ms-2"></i>
                    </button>
                </form>
                <p class="auth-switch mb-0">Déjà inscrit ?
                    <a href="index.php?controller=auth&action=connexion">Se connecter</a>
                </p>
            </div>
        </div>
    </div>
</section>
