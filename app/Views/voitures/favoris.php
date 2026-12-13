<section class="container page-panier">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold mb-1">Mes favoris</h1>
            <p class="text-secondary mb-0">Retrouvez ici les véhicules que vous avez sauvegardés.</p>
        </div>
        <?php if (count($voitures) > 0): ?>
            <form method="post" action="index.php?controller=voiture&action=viderFavoris">
                <button type="submit" class="btn btn-outline-danger">
                    <i class="bi bi-trash"></i> Vider les favoris
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($message !== null): ?>
        <div class="alert alert-<?= e($message[0]) ?>" role="status"><?= e($message[1]) ?></div>
    <?php endif; ?>

    <?php if (count($voitures) === 0): ?>
        <div class="card border-0 shadow-sm text-center p-5">
            <i class="bi bi-heart display-4 text-secondary"></i>
            <p class="h5 mt-3">Vous n’avez aucun favori pour le moment.</p>
            <a href="index.php" class="btn btn-accent align-self-center mt-2">Découvrir le catalogue</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($voitures as $voiture): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="car-card">
                        <a href="index.php?controller=voiture&action=detail&code=<?= e($voiture['code']) ?>" class="car-img">
                            <img src="assets/img/cars/<?= e($voiture['image']) ?>" alt="<?= e($voiture['designation']) ?>">
                            <span class="badge badge-marque"><?= e($voiture['marque']) ?></span>
                        </a>
                        <div class="car-body">
                            <h2 class="car-title"><?= e($voiture['designation']) ?></h2>
                            <ul class="car-meta">
                                <li><i class="bi bi-calendar3"></i> <?= e($voiture['annee']) ?></li>
                                <li><i class="bi bi-speedometer"></i> <?= number_format((int) $voiture['kilometrage'], 0, ',', ' ') ?> km</li>
                            </ul>
                            <div class="car-footer">
                                <span class="car-prix"><?= number_format((int) $voiture['prix'], 0, ',', ' ') ?> <small>DT</small></span>
                                <a class="btn btn-dark btn-sm" href="index.php?controller=voiture&action=detail&code=<?= e($voiture['code']) ?>">Détails</a>
                            </div>
                            <form method="post" action="index.php?controller=voiture&action=retirerFavori" class="mt-3">
                                <input type="hidden" name="code" value="<?= e($voiture['code']) ?>">
                                <button type="submit" class="btn btn-outline-danger w-100">
                                    <i class="bi bi-heart-fill"></i> Retirer des favoris
                                </button>
                            </form>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
