<section class="container page-admin">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a class="admin-back-link" href="index.php?controller=admin&action=dashboard">
                <i class="bi bi-arrow-left me-1"></i> Tableau de bord
            </a>
            <h1 class="fw-bold mb-0 mt-2">Gestion des véhicules</h1>
        </div>
        <a class="btn btn-accent" href="index.php?controller=voiture&action=form">
            <i class="bi bi-plus-lg me-1"></i> Ajouter un véhicule
        </a>
    </div>
    <?php if ($message): ?>
        <div class="alert alert-<?= $message[0] ?> alert-dismissible fade show">
            <?= e($message[1]) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-header admin-head d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">Véhicules du catalogue</h2>
            <span class="small text-white-50"><?= count($voitures) ?> au total</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Code</th><th></th><th>Désignation</th><th>Marque</th><th>Année</th>
                        <th>Prix</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($voitures as $v): ?>
                    <tr>
                        <td><?= e($v['code']) ?></td>
                        <td><img class="thumb" src="assets/img/cars/<?= e($v['image']) ?>" alt=""></td>
                        <td class="fw-semibold"><?= e($v['designation']) ?></td>
                        <td><?= e($v['marque']) ?></td>
                        <td><?= e($v['annee']) ?></td>
                        <td><?= number_format((int) $v['prix'], 0, ',', ' ') ?> DT</td>
                        <td class="text-end">
                            <form action="index.php" method="get" class="d-inline">
                                <input type="hidden" name="controller" value="voiture">
                                <input type="hidden" name="action" value="form">
                                <input type="hidden" name="code" value="<?= e($v['code']) ?>">
                                <button type="submit" class="btn btn-warning btn-sm">Éditer</button>
                            </form>
                            <form action="index.php?controller=voiture&action=delete" method="post" class="d-inline"
                                  onsubmit="return confirm('Supprimer cette voiture ?');">
                                <input type="hidden" name="code" value="<?= e($v['code']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
