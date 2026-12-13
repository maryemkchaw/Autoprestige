<section class="container page-admin">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a class="admin-back-link" href="index.php?controller=admin&action=dashboard">
                <i class="bi bi-arrow-left me-1"></i> Tableau de bord
            </a>
            <h1 class="fw-bold mb-0 mt-2">Gestion des commandes</h1>
        </div>
        <a class="btn btn-outline-dark" href="index.php?controller=voiture&action=gestion">Gérer les véhicules</a>
    </div>

    <?php if ($message !== null): ?>
        <div class="alert alert-<?= e($message[0]) ?>" role="status"><?= e($message[1]) ?></div>
    <?php endif; ?>

    <?php if (count($commandes) === 0): ?>
        <div class="alert alert-info">Aucune commande enregistrée.</div>
    <?php else: ?>
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="admin-head">
                        <tr>
                            <th>Commande</th>
                            <th>Client</th>
                            <th>Véhicules</th>
                            <th>Total</th>
                            <th>Date</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commandes as $commande): ?>
                            <tr>
                                <td>#<?= e($commande['code']) ?></td>
                                <td>
                                    <strong><?= e($commande['client_nom']) ?></strong><br>
                                    <a href="mailto:<?= e($commande['client_email']) ?>"><?= e($commande['client_email']) ?></a>
                                </td>
                                <td>
                                    <ul class="mb-0 ps-3">
                                        <?php foreach ($commande['lignes'] as $ligne): ?>
                                            <li>
                                                <?= e($ligne['designation_complete']) ?>
                                                <span class="text-secondary">
                                                    — <?= number_format((int) $ligne['prix'], 0, ',', ' ') ?> DT
                                                </span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                                <td><?= number_format((int) $commande['total'], 0, ',', ' ') ?> DT</td>
                                <td><?= e(date('d/m/Y H:i', strtotime($commande['created_at']))) ?></td>
                                <td>
                                    <?php if ($commande['statut'] === 'en_attente'): ?>
                                        <span class="badge text-bg-warning mb-2">En attente</span>
                                        <form method="post" action="index.php?controller=commande&action=changerStatut"
                                              class="mb-2">
                                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="code" value="<?= e($commande['code']) ?>">
                                            <input type="hidden" name="statut" value="confirmee">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                Confirmer la commande
                                            </button>
                                        </form>
                                        <form method="post" action="index.php?controller=commande&action=changerStatut">
                                            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="code" value="<?= e($commande['code']) ?>">
                                            <input type="hidden" name="statut" value="annulee">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                Annuler
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="badge <?= $commande['statut'] === 'confirmee' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                            <?= $commande['statut'] === 'confirmee' ? 'Confirmée' : 'Annulée' ?>
                                        </span>
                                        <?php if ($commande['statut'] === 'confirmee'): ?>
                                            <div class="small mt-2">
                                                <?php if ($commande['email_status'] === 'envoye'): ?>
                                                    E-mail envoyé
                                                    <?php if ($commande['email_sent_at'] !== null): ?>
                                                        le <?= e(date('d/m/Y H:i', strtotime($commande['email_sent_at']))) ?>
                                                    <?php endif; ?>
                                                <?php elseif ($commande['email_status'] === 'echec'): ?>
                                                    <span class="text-danger">Échec de l’e-mail</span>
                                                    <form method="post" action="index.php?controller=commande&action=reenvoyerEmail"
                                                          class="mt-1">
                                                        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
                                                        <input type="hidden" name="code" value="<?= e($commande['code']) ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-dark">
                                                            Réessayer l’e-mail
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-secondary">
                                                        E-mail <?= $commande['email_status'] === 'en_cours' ? 'en cours' : 'à envoyer' ?>
                                                    </span>
                                                <?php endif; ?>
                                                <div class="text-secondary">
                                                    Tentatives : <?= e($commande['email_attempts']) ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</section>
