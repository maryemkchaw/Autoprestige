<section class="container page-admin">
    <div class="card shadow-sm border-0 mx-auto" style="max-width: 760px;">
        <div class="card-header admin-head"><h5 class="mb-0"><?= e($title) ?></h5></div>
        <div class="card-body">

            <?php if (count($erreurs) > 0): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="index.php?controller=voiture&action=save" method="post">
                <input type="hidden" name="code" value="<?= e($voiture['code']) ?>">

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Désignation</label>
                        <input type="text" name="designation" class="form-control" value="<?= e($voiture['designation']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Marque</label>
                        <select name="code_marque" class="form-select">
                            <option value="">Choisir…</option>
                            <?php foreach ($marques as $m): ?>
                                <option value="<?= e($m['code']) ?>" <?= (string) $m['code'] === (string) $voiture['code_marque'] ? 'selected' : '' ?>>
                                    <?= e($m['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Année</label>
                        <input type="text" name="annee" class="form-control" value="<?= e($voiture['annee']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Prix (DT)</label>
                        <input type="text" name="prix" class="form-control" value="<?= e($voiture['prix']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Kilométrage</label>
                        <input type="text" name="kilometrage" class="form-control" value="<?= e($voiture['kilometrage']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Carburant</label>
                        <select name="carburant" class="form-select">
                            <?php foreach ($carburants as $c): ?>
                                <option <?= $c === $voiture['carburant'] ? 'selected' : '' ?>><?= e($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Image (nom du fichier dans <code>public/assets/img/cars/</code>)</label>
                        <input type="text" name="image" class="form-control" placeholder="ex. golf.jpg (vide = image par défaut)"
                               value="<?= e($voiture['image']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Photo 2</label>
                        <input type="text" name="image_secondaire" class="form-control" value="<?= e($voiture['image_secondaire'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Photo 3</label>
                        <input type="text" name="image_troisieme" class="form-control" value="<?= e($voiture['image_troisieme'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Remise (%)</label>
                        <input type="number" name="remise_pct" min="0" max="70" class="form-control" value="<?= e($voiture['remise_pct'] ?? 0) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Stock</label>
                        <input type="number" name="stock" min="0" class="form-control" value="<?= e($voiture['stock'] ?? 1) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" rows="4" class="form-control"><?= e($voiture['description']) ?></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="index.php?controller=voiture&action=gestion" class="btn btn-secondary">Annuler</a>
                    <button type="submit" class="btn btn-success">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</section>
