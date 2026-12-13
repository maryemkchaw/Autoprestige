// Catalogue dynamique : le serveur renvoie du JSON, JavaScript construit les cartes.
// (Chapitre AJAX, partie B : fetch + response.json() + template literals)

const zone = document.getElementById("resultat");
let dernierAppel = 0;   // évite qu'une réponse lente écrase une réponse plus récente

// Protège contre les failles XSS : innerHTML interprète le HTML
function echapper(texte) {
    return String(texte)
        .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
}

// Appelée à chaque changement de marque ou de saisie
async function chercherVoitures() {
    const marque = document.getElementById("marque").value;
    const q = document.getElementById("q").value;
    const url = "index.php?controller=voiture&action=liste"
              + "&marque=" + encodeURIComponent(marque)
              + "&q=" + encodeURIComponent(q);
    const numero = ++dernierAppel;

    try {
        const response = await fetch(url);
        if (!response.ok) {
            throw new Error("Erreur HTTP " + response.status);
        }
        const voitures = await response.json();
        if (numero === dernierAppel) {
            afficherVoitures(voitures);
        }
    } catch (erreur) {
        zone.innerHTML = `<div class="col-12"><div class="alert alert-danger">
            Impossible de charger les voitures : ${echapper(erreur.message)}</div></div>`;
    }
}

// Construit les cartes avec des template literals puis les place dans la page
function afficherVoitures(voitures) {
    document.getElementById("compteur").textContent =
        voitures.length + (voitures.length > 1 ? " véhicules" : " véhicule");

    if (voitures.length === 0) {
        zone.innerHTML = `<div class="col-12 text-center vide">
            <i class="bi bi-emoji-frown"></i><p>Aucune voiture ne correspond à votre recherche.</p></div>`;
        return;
    }

    let cartes = "";
    for (const v of voitures) {
        const prix = Number(v.prix).toLocaleString("fr-FR");
        const km = Number(v.kilometrage).toLocaleString("fr-FR");
        const favori = v._favori === true;
        const remise = Number(v.remise_pct || 0);
        const prixRemise = remise > 0 ? Number(v.prix) * (100 - remise) / 100 : Number(v.prix);
        cartes += `
        <div class="col-sm-6 col-lg-4">
            <article class="car-card">
                <a href="index.php?controller=voiture&action=detail&code=${v.code}" class="car-img">
                    <img src="assets/img/cars/${echapper(v.image)}" alt="${echapper(v.designation)}" loading="lazy">
                    <span class="badge badge-marque">${echapper(v.marque)}</span>
                    ${remise > 0 ? `<span class="discount-ribbon">-${remise}%</span>` : ""}
                </a>
                <button type="button"
                        class="favorite-button ${favori ? "active" : ""}"
                        data-code="${Number(v.code)}"
                        aria-label="${favori ? "Retirer des favoris" : "Ajouter aux favoris"}"
                        title="${favori ? "Retirer des favoris" : "Ajouter aux favoris"}">
                    <i class="bi ${favori ? "bi-heart-fill" : "bi-heart"}"></i>
                </button>
                <div class="car-body">
                    <h3 class="car-title">${echapper(v.designation)}</h3>
                    <ul class="car-meta">
                        <li><i class="bi bi-calendar3"></i> ${v.annee}</li>
                        <li><i class="bi bi-speedometer"></i> ${km} km</li>
                        <li><i class="bi bi-fuel-pump"></i> ${echapper(v.carburant)}</li>
                    </ul>
                    <div class="car-footer">
                        ${remise > 0
                            ? `<span class="car-prix promo-price">${prixRemise.toLocaleString("fr-FR", {maximumFractionDigits: 0})} <small>DT</small><del>${prix} DT</del></span>`
                            : `<span class="car-prix">${prix} <small>DT</small></span>`}
                        <a class="btn btn-dark btn-sm" href="index.php?controller=voiture&action=detail&code=${v.code}">Détails</a>
                    </div>
                    <form method="post" action="index.php?controller=voiture&action=ajouterPanier" class="mt-3">
                        <input type="hidden" name="code" value="${Number(v.code)}">
                        <button type="submit" class="btn btn-outline-dark w-100">
                            <i class="bi bi-bag-plus"></i> Ajouter au panier
                        </button>
                    </form>
                </div>
            </article>
        </div>`;
    }
    zone.innerHTML = cartes;
    zone.querySelectorAll(".favorite-button").forEach((bouton) => {
        bouton.addEventListener("click", basculerFavoriCarte);
    });
}

async function basculerFavoriCarte(event) {
    const bouton = event.currentTarget;
    const corps = new URLSearchParams({
        code: bouton.dataset.code,
        ajax: "1",
    });

    try {
        const response = await fetch("index.php?controller=voiture&action=basculerFavori", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: corps.toString(),
        });
        if (!response.ok) {
            throw new Error("Impossible de modifier les favoris.");
        }
        const resultat = await response.json();
        bouton.classList.toggle("active", resultat.favori);
        bouton.querySelector("i").className = resultat.favori ? "bi bi-heart-fill" : "bi bi-heart";
        bouton.setAttribute("aria-label", resultat.favori ? "Retirer des favoris" : "Ajouter aux favoris");
        bouton.title = resultat.favori ? "Retirer des favoris" : "Ajouter aux favoris";

        document.querySelectorAll(".favorite-nav-count").forEach((compteur) => {
            compteur.textContent = resultat.count;
        });
    } catch (erreur) {
        zone.insertAdjacentHTML("afterbegin",
            `<div class="col-12"><div class="alert alert-danger">${echapper(erreur.message)}</div></div>`);
    }
}

// Premier affichage au chargement de la page
chercherVoitures();
