<section class="container page-panier">
    <a class="back-link" href="index.php?controller=commande&action=mesCommandes">
        <i class="bi bi-arrow-left"></i> Retour à mes commandes
    </a>
    <div class="d-flex justify-content-between align-items-center mt-3 mb-4">
        <div>
            <h1 class="fw-bold mb-1">Commande #<?= e($commande['code']) ?></h1>
            <p class="text-secondary mb-0">Passée le <?= e(date('d/m/Y à H:i', strtotime($commande['created_at']))) ?></p>
        </div>
        <?php
        $labels = ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'annulee' => 'Annulée'];
        ?>
        <span class="order-status <?= $commande['statut'] === 'confirmee' ? 'status-confirmed' : ($commande['statut'] === 'annulee' ? 'status-cancelled' : 'status-pending') ?>">
            <?= e($labels[$commande['statut']] ?? $commande['statut']) ?>
        </span>
    </div>

    <?php if (isset($_GET['avis']) && $_GET['avis'] === 'ok'): ?>
        <div class="alert alert-success">Merci, votre avis sur le véhicule a été publié.</div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Véhicule</th><th>Prix</th><th>Votre avis</th></tr></thead>
                <tbody>
                <?php foreach ($lignes as $ligne): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img class="panier-image" src="assets/img/cars/<?= e($ligne['image']) ?>" alt="">
                                <strong><?= e($ligne['designation_complete']) ?></strong>
                            </div>
                        </td>
                        <td class="fw-bold"><?= number_format((int) $ligne['prix'], 0, ',', ' ') ?> DT</td>
                        <td>
                            <?php if ($commande['statut'] === 'confirmee'): ?>
                                <form method="post" action="index.php?controller=commande&action=laisserAvis" class="d-flex gap-2 align-items-center">
                                    <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="commande" value="<?= e($commande['code']) ?>">
                                    <input type="hidden" name="voiture" value="<?= e($ligne['voiture_code']) ?>">
                                    <select name="note" class="form-select form-select-sm" style="max-width:110px" required>
                                        <option value="">Note</option>
                                        <?php for ($n = 5; $n >= 1; $n--): ?><option value="<?= $n ?>"><?= $n ?>/5</option><?php endfor; ?>
                                    </select>
                                    <input name="commentaire" class="form-control form-control-sm" maxlength="1000" placeholder="Votre avis…">
                                    <button type="submit" class="btn btn-sm btn-accent"><i class="bi bi-star"></i></button>
                                </form>
                            <?php else: ?>
                                <span class="text-secondary small">Disponible après confirmation</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr><th colspan="2" class="text-end">Total</th><td class="panier-total"><?= number_format((int) $commande['total'], 0, ',', ' ') ?> DT</td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>
