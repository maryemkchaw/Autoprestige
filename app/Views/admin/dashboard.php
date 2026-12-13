<section class="container page-admin">
    <div class="admin-welcome mb-4">
        <div>
            <span class="admin-eyebrow">ESPACE ADMINISTRATEUR</span>
            <h1 class="fw-bold mb-1">Tableau de bord</h1>
            <p class="mb-0">Retrouvez ici les indicateurs et les dernières commandes.</p>
        </div>
        <a class="btn btn-accent" href="index.php?controller=commande&action=gestion">
            <i class="bi bi-receipt me-1"></i> Gérer les commandes
        </a>
    </div>

    <div class="row g-3 mb-4">
        <?php
        $cartes = [
            ['bi-car-front', 'Véhicules', $stats['voitures'], 'Voir le catalogue', 'index.php?controller=voiture&action=gestion'],
            ['bi-people', 'Clients inscrits', $stats['clients'], 'Comptes clients', null],
            ['bi-receipt', 'Commandes', $stats['commandes'], 'Gérer les commandes', 'index.php?controller=commande&action=gestion'],
            ['bi-hourglass-split', 'À traiter', $stats['en_attente'], 'Commandes en attente', 'index.php?controller=commande&action=gestion'],
            ['bi-bag-check', 'Véhicules vendus', $stats['vendus'], 'Commandes confirmées', null],
            ['bi-cash-stack', 'Chiffre d’affaires', e($stats['ca']) . ' DT', 'Montant arrondi en milliers', null],
            ['bi-star-fill', 'Note du site', number_format((float) $avisSite['moyenne'], 1, ',', '.') . '/5', (int) $avisSite['nombre'] . ' avis clients', null],
        ];
        foreach ($cartes as $carte): ?>
            <div class="col-6 col-xl-3">
                <article class="admin-stat">
                    <span class="admin-stat-icon"><i class="bi <?= e($carte[0]) ?>"></i></span>
                    <span class="admin-stat-label"><?= e($carte[1]) ?></span>
                    <strong><?= e($carte[2]) ?></strong>
                    <?php if ($carte[4] !== null): ?><a href="<?= e($carte[4]) ?>"><?= e($carte[3]) ?> <i class="bi bi-arrow-right"></i></a>
                    <?php else: ?><span class="admin-stat-note"><?= e($carte[3]) ?></span><?php endif; ?>
                </article>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card admin-table-card mb-4">
        <div class="card-header admin-table-heading">
            <div><h2 class="h5 mb-1">Performance des véhicules</h2><p class="small mb-0">Ventes, stock, progression et avis clients.</p></div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Produit</th><th>Prix</th><th>Remise</th><th>Stock</th><th>Vendus</th><th>Tendance</th><th>Note clients</th><th>Rang</th></tr></thead>
                <tbody>
                <?php $rang = 1; foreach ($produits as $produit): ?>
                    <tr>
                        <td><div class="d-flex align-items-center gap-2"><img class="thumb" src="assets/img/cars/<?= e($produit['image']) ?>" alt=""><div><strong><?= e($produit['designation']) ?></strong><br><small class="text-secondary"><?= e($produit['marque']) ?></small></div></div></td>
                        <td><?= number_format((int) $produit['prix'], 0, ',', ' ') ?> DT</td>
                        <td><?= (int) $produit['remise_pct'] ?>%</td>
                        <td><span class="badge <?= (int) $produit['stock'] > 0 ? 'text-bg-success' : 'text-bg-danger' ?>"><?= (int) $produit['stock'] ?></span></td>
                        <td><?= (int) $produit['vendus'] ?></td>
                        <td><?php if ((int) $produit['vendus'] > 0): ?><span class="text-success"><i class="bi bi-arrow-up-right"></i> En progression</span><?php else: ?><span class="text-secondary"><i class="bi bi-dash-circle"></i> À développer</span><?php endif; ?></td>
                        <td><strong><?= number_format((float) $produit['moyenne'], 1, ',', '.') ?>/5</strong><br><small class="text-secondary"><?= (int) $produit['nombre_avis'] ?> avis</small></td>
                        <td><span class="badge rounded-pill bg-dark">#<?= $rang++ ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card admin-table-card">
        <div class="card-header admin-table-heading">
            <div>
                <h2 class="h5 mb-1">Commandes récentes</h2>
                <p class="small mb-0">Les six dernières commandes enregistrées.</p>
            </div>
            <a class="btn btn-outline-dark btn-sm" href="index.php?controller=commande&action=gestion">Tout afficher</a>
        </div>
        <?php if ($commandesRecentes === []): ?>
            <div class="admin-empty">
                <i class="bi bi-inbox"></i>
                <p class="mb-0">Aucune commande pour le moment.</p>
            </div>
        <?php else: ?>
            <?php
            $classesStatut = [
                'en_attente' => 'status-pending',
                'confirmee' => 'status-confirmed',
                'annulee' => 'status-cancelled',
            ];
            $libellesStatut = [
                'en_attente' => 'En attente',
                'confirmee' => 'Confirmée',
                'annulee' => 'Annulée',
            ];
            ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Commande</th><th>Client</th><th>Articles</th><th>Total</th><th>Date</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($commandesRecentes as $commande): ?>
                        <tr>
                            <td class="fw-semibold">#<?= e($commande['code']) ?></td>
                            <td>
                                <span class="fw-semibold"><?= e($commande['client_nom']) ?></span><br>
                                <span class="small text-muted"><?= e($commande['client_email']) ?></span>
                            </td>
                            <td><?= e($commande['nombre_articles']) ?></td>
                            <td><?= number_format((int) $commande['total'], 0, ',', ' ') ?> DT</td>
                            <td><?= e(date('d/m/Y', strtotime($commande['created_at']))) ?></td>
                            <td><span class="order-status <?= e($classesStatut[$commande['statut']] ?? '') ?>">
                                <?= e($libellesStatut[$commande['statut']] ?? $commande['statut']) ?>
                            </span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
