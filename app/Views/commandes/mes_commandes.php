<section class="container page-panier">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <span class="admin-eyebrow">ESPACE CLIENT</span>
            <h1 class="fw-bold mb-1">Mes commandes</h1>
            <p class="text-secondary mb-0">Consultez l’ensemble de vos demandes et leur statut.</p>
        </div>
    </div>

    <?php if (isset($_GET['avis']) && $_GET['avis'] === 'ok'): ?>
        <div class="alert alert-success">Votre évaluation du site a été enregistrée. Merci !</div>
    <?php endif; ?>

    <?php if ($commandes === []): ?>
        <div class="card border-0 shadow-sm text-center p-5">
            <i class="bi bi-receipt display-4 text-secondary"></i>
            <p class="h5 mt-3">Vous n’avez pas encore passé de commande.</p>
            <a href="index.php" class="btn btn-accent align-self-center mt-2">Découvrir les véhicules</a>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Commande</th><th>Date</th><th>Articles</th><th>Total</th><th>Statut</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($commandes as $commande): ?>
                        <tr>
                            <td class="fw-bold">#<?= e($commande['code']) ?></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($commande['created_at']))) ?></td>
                            <td><?= e($commande['nombre_articles']) ?></td>
                            <td><?= number_format((int) $commande['total'], 0, ',', ' ') ?> DT</td>
                            <td>
                                <?php
                                $labels = ['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'annulee' => 'Annulée'];
                                $classes = ['en_attente' => 'status-pending', 'confirmee' => 'status-confirmed', 'annulee' => 'status-cancelled'];
                                ?>
                                <span class="order-status <?= e($classes[$commande['statut']] ?? '') ?>">
                                    <?= e($labels[$commande['statut']] ?? $commande['statut']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-dark btn-sm" href="index.php?controller=commande&action=detail&code=<?= e($commande['code']) ?>">
                                    Voir le détail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mt-4 p-4">
        <h2 class="h5">Évaluer AutoPrestige</h2>
        <p class="text-secondary">Partagez votre expérience globale avec notre concession.</p>
        <form method="post" action="index.php?controller=commande&action=noterSite">
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <div class="mb-3">
                <label class="form-label">Évaluation globale</label>
                <select name="note" class="form-select" required>
                    <option value="">Choisir une note</option>
                    <?php for ($n = 5; $n >= 1; $n--): ?>
                        <option value="<?= $n ?>"><?= $n ?>/5 — <?= str_repeat('★', $n) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Votre avis</label>
                <textarea name="commentaire" class="form-control" rows="3" maxlength="1000"></textarea>
            </div>
            <button type="submit" class="btn btn-accent"><i class="bi bi-star-fill me-1"></i>Publier mon avis</button>
        </form>
    </div>
</section>
