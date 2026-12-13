<section class="container page-panier">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="fw-bold mb-1">Mon panier</h1>
            <p class="text-secondary mb-0">Votre sélection de véhicules à proposer à la concession.</p>
        </div>
        <?php if (count($voitures) > 0): ?>
            <form method="post" action="index.php?controller=voiture&action=viderPanier">
                <button type="submit" class="btn btn-outline-danger">
                    <i class="bi bi-trash"></i> Vider le panier
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($message !== null): ?>
        <div class="alert alert-<?= e($message[0]) ?>" role="status"><?= e($message[1]) ?></div>
    <?php endif; ?>

    <?php if (count($voitures) === 0): ?>
        <div class="card border-0 shadow-sm text-center p-5">
            <i class="bi bi-bag display-4 text-secondary"></i>
            <p class="h5 mt-3">Votre panier est vide.</p>
            <a href="index.php" class="btn btn-accent align-self-center mt-2">Découvrir le catalogue</a>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Véhicule</th>
                            <th scope="col">Marque</th>
                            <th scope="col">Prix</th>
                            <th scope="col" class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($voitures as $voiture): ?>
                            <tr>
                                <td>
                                    <a class="d-flex align-items-center gap-3 text-decoration-none text-dark"
                                       href="index.php?controller=voiture&action=detail&code=<?= e($voiture['code']) ?>">
                                        <img class="panier-image" src="assets/img/cars/<?= e($voiture['image']) ?>"
                                             alt="<?= e($voiture['designation']) ?>">
                                        <strong><?= e($voiture['designation']) ?></strong>
                                    </a>
                                </td>
                                <td><?= e($voiture['marque']) ?></td>
                                <td class="fw-bold"><?= number_format((int) $voiture['prix'], 0, ',', ' ') ?> DT</td>
                                <td class="text-end">
                                    <form method="post" action="index.php?controller=voiture&action=retirerDuPanier">
                                        <input type="hidden" name="code" value="<?= e($voiture['code']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-x-lg"></i> Retirer
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th colspan="2" class="text-end">Total de la sélection</th>
                            <td colspan="2" class="panier-total">
                                <?= number_format(array_sum(array_map(function (array $voiture): int {
                                    return (int) $voiture['prix'];
                                }, $voitures)), 0, ',', ' ') ?> DT
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="p-3 text-secondary small">
                Cette demande n’est pas encore une commande confirmée. L’administrateur vérifiera la disponibilité
                et vous contactera pour convenir de la suite et du règlement.
            </div>
            <div class="px-3 pb-3">
                <?php if (isset($client) && is_array($client)): ?>
                    <form method="post" action="index.php?controller=commande&action=creer">
                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="btn btn-accent btn-lg w-100">
                            <i class="bi bi-send"></i> Envoyer ma demande à la concession
                        </button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-accent btn-lg w-100"
                       href="index.php?controller=auth&action=connexion&msg=commande">
                        <i class="bi bi-person-check"></i> Connectez-vous pour envoyer une demande
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
