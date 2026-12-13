<section class="hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <span class="hero-badge"><i class="bi bi-patch-check-fill"></i> Véhicules contrôlés & garantis</span>
                <h1 class="hero-title">Trouvez la voiture <span class="text-accent">qui vous ressemble</span></h1>
                <p class="hero-text">Neuves ou d'occasion, citadines, SUV, sportives ou électriques :
                   parcourez notre sélection et filtrez-la instantanément.</p>
                <div class="hero-actions">
                    <a href="#catalogue" class="btn btn-accent btn-lg"><i class="bi bi-search me-2"></i>Voir les véhicules</a>
                    <a href="tel:+21674000000" class="btn btn-outline-light btn-lg"><i class="bi bi-telephone me-2"></i>Nous contacter</a>
                </div>
                <div class="hero-trust">
                    <span><strong>24</strong> véhicules disponibles</span>
                    <span><strong>0 frais</strong> dossier estimatif</span>
                    <span><strong>Garantie</strong> sur les véhicules contrôlés</span>
                </div>
            </div>
            <div class="col-lg-6">
                <img class="hero-img" src="assets/img/cars/bmw-m4.jpg" alt="BMW M4 Competition">
            </div>
        </div>
    </div>
</section>

<section id="catalogue" class="container filter-wrap">
    <div class="filter-card">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="marque" class="form-label">Marque</label>
                <select id="marque" class="form-select" onchange="chercherVoitures()">
                    <option value="0">Toutes les marques</option>
                    <?php foreach ($marques as $m): ?>
                        <option value="<?= e($m['code']) ?>"><?= e($m['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label for="q" class="form-label">Rechercher un modèle</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="q" class="form-control" placeholder="Ex. Golf, Clio, Model 3…"
                           oninput="chercherVoitures()" autocomplete="off">
                </div>
            </div>
            <div class="col-md-3 text-md-end">
                <span id="compteur" class="compteur"></span>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div id="resultat" class="row g-4"></div>
</section>

<script src="assets/js/catalogue.js"></script>
