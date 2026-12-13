<section class="container detail-page">
    <a href="index.php" class="back-link"><i class="bi bi-arrow-left"></i> Retour au catalogue</a>
    <div class="row g-4 mt-1">
        <div class="col-lg-7">
            <div class="detail-img-wrap">
                <img id="detail-main-image" src="assets/img/cars/<?= e($voiture['image']) ?>" alt="<?= e($voiture['designation']) ?>">
            </div>
            <div class="detail-gallery mt-3">
                <?php
                $photos = array_unique(array_filter([
                    $voiture['image'] ?? '',
                    $voiture['image_secondaire'] ?? '',
                    $voiture['image_troisieme'] ?? '',
                ]));
                foreach ($photos as $photo):
                ?>
                    <button type="button" class="detail-thumb" data-image="<?= e($photo) ?>">
                        <img src="assets/img/cars/<?= e($photo) ?>" alt="<?= e($voiture['designation']) ?>">
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-lg-5">
            <span class="badge badge-marque"><?= e($voiture['marque']) ?></span>
            <h1 class="detail-title"><?= e($voiture['designation']) ?></h1>
            <?php
            $remise = (int) ($voiture['remise_pct'] ?? 0);
            $prixPromo = $remise > 0 ? (int) round(((int) $voiture['prix']) * (100 - $remise) / 100) : (int) $voiture['prix'];
            ?>
            <div class="detail-prix">
                <?= number_format($prixPromo, 0, ',', ' ') ?> <small>DT</small>
                <?php if ($remise > 0): ?><del><?= number_format((int) $voiture['prix'], 0, ',', ' ') ?> DT</del><span class="promo-badge">-<?= $remise ?>%</span><?php endif; ?>
            </div>

            <ul class="specs">
                <li><i class="bi bi-calendar3"></i><span>Année</span><strong><?= e($voiture['annee']) ?></strong></li>
                <li><i class="bi bi-speedometer"></i><span>Kilométrage</span><strong><?= number_format((int) $voiture['kilometrage'], 0, ',', ' ') ?> km</strong></li>
                <li><i class="bi bi-fuel-pump"></i><span>Carburant</span><strong><?= e($voiture['carburant']) ?></strong></li>
            </ul>

            <p class="detail-desc"><?= nl2br(e($voiture['description'])) ?></p>

            <form method="post" action="index.php?controller=voiture&action=ajouterPanier" class="mb-3">
                <input type="hidden" name="code" value="<?= e($voiture['code']) ?>">
                <button type="submit" class="btn btn-accent btn-lg w-100">
                    <i class="bi bi-bag-plus"></i> Ajouter au panier
                </button>
            </form>
            <?php $estFavori = isset($_SESSION['favoris'][$voiture['code']]); ?>
            <form method="post" action="index.php?controller=voiture&action=basculerFavori" class="mb-3">
                <input type="hidden" name="code" value="<?= e($voiture['code']) ?>">
                <button type="submit" class="btn <?= $estFavori ? 'btn-danger' : 'btn-outline-danger' ?> btn-lg w-100">
                    <i class="bi <?= $estFavori ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                    <?= $estFavori ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>
                </button>
            </form>
            <a href="tel:+21674000000" class="btn btn-accent btn-lg w-100">
                <i class="bi bi-telephone"></i> Réserver un essai
            </a>
        </div>
    </div>
</section>
<section class="container pb-5">
    <div class="row g-4">
        <div class="col-lg-7">
            <h2 class="h4 fw-bold">Avis des acheteurs</h2>
            <?php if ($avis === []): ?>
                <p class="text-secondary">Ce véhicule n’a pas encore reçu d’avis.</p>
            <?php else: ?>
                <?php foreach ($avis as $avisClient): ?>
                    <article class="card border-0 shadow-sm mb-3 p-3">
                        <div class="d-flex justify-content-between">
                            <strong><?= e($avisClient['client_nom']) ?></strong>
                            <span class="text-warning"><?= str_repeat('★', (int) $avisClient['note']) ?><span class="text-secondary"><?= str_repeat('☆', 5 - (int) $avisClient['note']) ?></span></span>
                        </div>
                        <?php if (($avisClient['commentaire'] ?? '') !== ''): ?><p class="mb-1 mt-2"><?= nl2br(e($avisClient['commentaire'])) ?></p><?php endif; ?>
                        <small class="text-secondary"><?= e(date('d/m/Y', strtotime($avisClient['created_at']))) ?></small>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm p-4 text-center">
                <span class="text-secondary">Évaluation globale du véhicule</span>
                <div class="display-5 fw-bold text-accent"><?= number_format((float) $statsAvis['moyenne'], 1, ',', '.') ?>/5</div>
                <div class="text-warning fs-4"><?= str_repeat('★', (int) round((float) $statsAvis['moyenne'])) ?></div>
                <small class="text-secondary"><?= (int) $statsAvis['nombre'] ?> avis</small>
            </div>
        </div>
    </div>
</section>
<script>
document.querySelectorAll(".detail-thumb").forEach(function (bouton) {
    bouton.addEventListener("click", function () {
        document.getElementById("detail-main-image").src = "assets/img/cars/" + bouton.dataset.image;
    });
});
</script>
