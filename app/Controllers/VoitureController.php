<?php
class VoitureController extends Controller
{
    private const CARBURANTS = ['Essence', 'Diesel', 'Hybride', 'Électrique'];

    // ------------------------------------------------------------------
    //  PARTIE PUBLIQUE (visiteurs)
    // ------------------------------------------------------------------

    // GET index.php?controller=voiture&action=index
    // Affiche la page du catalogue. Les voitures sont chargées ensuite par AJAX.
    public function index(): void
    {
        $marques = (new MarqueModel())->findAll();
        $this->render('voitures/index', [
            'title'   => 'Catalogue',
            'marques' => $marques,
        ]);
    }

    // GET index.php?controller=voiture&action=liste&marque=2&q=golf
    // Appelée par fetch() : renvoie du JSON, pas de HTML.
    public function liste(): void
    {
        $marque = isset($_GET['marque']) ? (int) $_GET['marque'] : 0;
        $motCle = isset($_GET['q']) ? trim($_GET['q']) : '';

        try {
            $voitures = (new VoitureModel())->filtrer($marque, $motCle);
            foreach ($voitures as &$voiture) {
                $voiture['_favori'] = isset($_SESSION['favoris'][$voiture['code']]);
            }
            unset($voiture);
            $this->json($voitures);
        } catch (PDOException $e) {
            $this->json(['erreur' => "Erreur d'accès à la base de données."], 500);
        }
    }

    public function favoris(): void
    {
        $codes = isset($_SESSION['favoris']) && is_array($_SESSION['favoris'])
            ? array_keys($_SESSION['favoris'])
            : [];

        $messages = [
            'ajoute' => ['success', 'Voiture ajoutée aux favoris.'],
            'retire' => ['info', 'Voiture retirée des favoris.'],
            'vide' => ['info', 'Tous les favoris ont été supprimés.'],
        ];
        $codeMessage = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';
        $message = isset($messages[$codeMessage]) ? $messages[$codeMessage] : null;

        $this->render('voitures/favoris', [
            'title' => 'Mes favoris',
            'voitures' => (new VoitureModel())->findByCodesWithMarque($codes),
            'message' => $message,
        ]);
    }

    public function basculerFavori(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php');
        }

        $code = isset($_POST['code']) ? (int) $_POST['code'] : 0;
        $ajax = isset($_POST['ajax']) && $_POST['ajax'] === '1';

        if ((new VoitureModel())->findWithMarque($code) === null) {
            if ($ajax) {
                $this->json(['erreur' => 'Voiture introuvable.'], 404);
            }
            $this->redirect('index.php');
        }

        if (!isset($_SESSION['favoris']) || !is_array($_SESSION['favoris'])) {
            $_SESSION['favoris'] = [];
        }

        $ajoute = !isset($_SESSION['favoris'][$code]);
        if ($ajoute) {
            $_SESSION['favoris'][$code] = $code;
        } else {
            unset($_SESSION['favoris'][$code]);
        }

        if ($ajax) {
            $this->json([
                'favori' => $ajoute,
                'count' => count($_SESSION['favoris']),
            ]);
        }

        $this->redirect('index.php?controller=voiture&action=favoris&msg='
                        . ($ajoute ? 'ajoute' : 'retire'));
    }

    public function retirerFavori(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=voiture&action=favoris');
        }

        $code = isset($_POST['code']) ? (int) $_POST['code'] : 0;
        if (isset($_SESSION['favoris'][$code])) {
            unset($_SESSION['favoris'][$code]);
        }
        $this->redirect('index.php?controller=voiture&action=favoris&msg=retire');
    }

    public function viderFavoris(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=voiture&action=favoris');
        }
        unset($_SESSION['favoris']);
        $this->redirect('index.php?controller=voiture&action=favoris&msg=vide');
    }

    // GET index.php?controller=voiture&action=detail&code=3
    public function detail(): void
    {
        $code = isset($_GET['code']) ? (int) $_GET['code'] : 0;

        try {
            $voiture = (new VoitureModel())->findWithMarque($code);
        } catch (PDOException $e) {
            $voiture = null;
        }

        if ($voiture === null) {
            http_response_code(404);
            exit('Voiture introuvable');
        }
        $this->render('voitures/detail', [
            'title'   => $voiture['designation'],
            'voiture' => $voiture,
            'statsAvis' => (new AvisModel())->findVoitureStats($code),
            'avis' => (new AvisModel())->findVoitureAvis($code),
        ]);
    }

    public function panier(): void
    {
        $codes = isset($_SESSION['panier']) && is_array($_SESSION['panier'])
            ? array_keys($_SESSION['panier'])
            : [];
        $messages = [
            'ajoute'      => ['success', 'Voiture ajoutée au panier.'],
            'retire'      => ['info', 'Voiture retirée du panier.'],
            'vide'        => ['info', 'Le panier a été vidé.'],
            'introuvable' => ['warning', 'Cette voiture n’est plus disponible.'],
            'indisponible' => ['warning', 'Un véhicule du panier n’est plus disponible. Vérifiez votre sélection.'],
            'securite'    => ['danger', 'Le formulaire a expiré. Rechargez la page et réessayez.'],
        ];
        $codeMessage = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';
        $message = isset($messages[$codeMessage]) ? $messages[$codeMessage] : null;

        $this->render('voitures/panier', [
            'title'    => 'Mon panier',
            'voitures' => (new VoitureModel())->findByCodesWithMarque($codes),
            'message'  => $message,
        ]);
    }

    public function ajouterPanier(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php');
        }

        $code = isset($_POST['code']) ? (int) $_POST['code'] : 0;
        if ((new VoitureModel())->findWithMarque($code) === null) {
            $this->redirect('index.php?controller=voiture&action=panier&msg=introuvable');
        }

        if (!isset($_SESSION['panier']) || !is_array($_SESSION['panier'])) {
            $_SESSION['panier'] = [];
        }
        $_SESSION['panier'][$code] = $code;
        $this->redirect('index.php?controller=voiture&action=panier&msg=ajoute');
    }

    public function retirerDuPanier(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=voiture&action=panier');
        }

        $code = isset($_POST['code']) ? (int) $_POST['code'] : 0;
        if (isset($_SESSION['panier'][$code])) {
            unset($_SESSION['panier'][$code]);
        }
        $this->redirect('index.php?controller=voiture&action=panier&msg=retire');
    }

    public function viderPanier(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=voiture&action=panier');
        }

        unset($_SESSION['panier']);
        $this->redirect('index.php?controller=voiture&action=panier&msg=vide');
    }

    // ------------------------------------------------------------------
    //  PARTIE ADMINISTRATION (authentification obligatoire)
    // ------------------------------------------------------------------

    // GET : liste de gestion (tableau avec Éditer / Supprimer)
    public function gestion(): void
    {
        $this->requireAdmin();

        $messages = [
            'ajoute'      => ['success', 'Voiture ajoutée avec succès.'],
            'modifie'     => ['success', 'Voiture modifiée avec succès.'],
            'supprime'    => ['success', 'Voiture supprimée avec succès.'],
            'introuvable' => ['warning', 'Voiture introuvable.'],
            'erreur'      => ['danger', "Erreur d'accès à la base de données."],
        ];
        $message = null;
        if (isset($_GET['msg']) && isset($messages[$_GET['msg']])) {
            $message = $messages[$_GET['msg']];
        }

        try {
            $voitures = (new VoitureModel())->findAllWithMarque();
        } catch (PDOException $e) {
            $voitures = [];
            $message = ['danger', 'Impossible de charger les voitures.'];
        }

        $this->render('voitures/gestion', [
            'title'    => 'Gestion des voitures',
            'voitures' => $voitures,
            'message'  => $message,
        ]);
    }

    // GET : formulaire vide (ajout) ou prérempli si &code=... (modification)
    public function form(): void
    {
        $this->requireAdmin();

        $voiture = $this->voitureVide();
        try {
            if (isset($_GET['code']) && $_GET['code'] !== '') {
                $voiture = (new VoitureModel())->find((int) $_GET['code']);
                if ($voiture === null) {
                    $this->redirect('index.php?controller=voiture&action=gestion&msg=introuvable');
                }
            }
            $this->afficherFormulaire($voiture, []);
        } catch (PDOException $e) {
            $this->redirect('index.php?controller=voiture&action=gestion&msg=erreur');
        }
    }

    // POST : valide puis enregistre (ajout ou modification)
    public function save(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=voiture&action=gestion');
        }

        $voiture = [
            'code'           => $_POST['code'] ?? '',
            'designation'    => trim($_POST['designation'] ?? ''),
            'annee'          => trim($_POST['annee'] ?? ''),
            'prix'           => trim($_POST['prix'] ?? ''),
            'kilometrage'    => trim($_POST['kilometrage'] ?? ''),
            'carburant'      => $_POST['carburant'] ?? '',
            'image'          => trim($_POST['image'] ?? ''),
            'image_secondaire' => trim($_POST['image_secondaire'] ?? ''),
            'image_troisieme' => trim($_POST['image_troisieme'] ?? ''),
            'remise_pct'     => trim($_POST['remise_pct'] ?? '0'),
            'stock'          => trim($_POST['stock'] ?? '1'),
            'description'    => trim($_POST['description'] ?? ''),
            'code_marque'    => $_POST['code_marque'] ?? '',
        ];

        $erreurs = $this->valider($voiture);

        try {
            if (count($erreurs) > 0) {
                $this->afficherFormulaire($voiture, $erreurs);   // on réaffiche le formulaire
                return;
            }
            if ($voiture['image'] === '') {
                $voiture['image'] = 'default.svg';
            }
            (new VoitureModel())->save($voiture);
            $modification = $voiture['code'] !== '';
            $this->redirect('index.php?controller=voiture&action=gestion&msg='
                            . ($modification ? 'modifie' : 'ajoute'));
        } catch (PDOException $e) {
            $this->redirect('index.php?controller=voiture&action=gestion&msg=erreur');
        }
    }

    // POST : suppression
    public function delete(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=voiture&action=gestion');   // accès direct refusé
        }

        $code = isset($_POST['code']) ? (int) $_POST['code'] : 0;
        try {
            $supprime = (new VoitureModel())->delete($code);
            $this->redirect('index.php?controller=voiture&action=gestion&msg='
                            . ($supprime ? 'supprime' : 'introuvable'));
        } catch (PDOException $e) {
            $this->redirect('index.php?controller=voiture&action=gestion&msg=erreur');
        }
    }

    // ------------------------------------------------------------------
    //  Méthodes internes (private : jamais appelables depuis l'URL)
    // ------------------------------------------------------------------

    private function voitureVide(): array
    {
        return ['code' => '', 'designation' => '', 'annee' => date('Y'), 'prix' => '',
                'kilometrage' => 0, 'carburant' => 'Essence', 'image' => '',
                'image_secondaire' => '', 'image_troisieme' => '', 'remise_pct' => 0, 'stock' => 1,
                'description' => '', 'code_marque' => ''];
    }

    private function afficherFormulaire(array $voiture, array $erreurs): void
    {
        $this->render('voitures/form', [
            'title'      => $voiture['code'] !== '' ? 'Modifier une voiture' : 'Ajouter une voiture',
            'voiture'    => $voiture,
            'erreurs'    => $erreurs,
            'marques'    => (new MarqueModel())->findAll(),
            'carburants' => self::CARBURANTS,
        ]);
    }

    // Validation côté serveur : renvoie la liste des erreurs
    private function valider(array $v): array
    {
        $erreurs = [];
        if ($v['designation'] === '') {
            $erreurs[] = 'La désignation est obligatoire.';
        }
        if (!ctype_digit($v['annee']) || (int) $v['annee'] < 1990 || (int) $v['annee'] > (int) date('Y') + 1) {
            $erreurs[] = "L'année doit être comprise entre 1990 et " . ((int) date('Y') + 1) . '.';
        }
        if (!ctype_digit($v['prix']) || (int) $v['prix'] <= 0) {
            $erreurs[] = 'Le prix doit être un entier positif.';
        }
        if (!ctype_digit($v['kilometrage'])) {
            $erreurs[] = 'Le kilométrage doit être un entier positif ou nul.';
        }
        if (!in_array($v['carburant'], self::CARBURANTS, true)) {
            $erreurs[] = 'Carburant invalide.';
        }
        if ($v['code_marque'] === '' || !ctype_digit((string) $v['code_marque'])) {
            $erreurs[] = 'Veuillez choisir une marque.';
        }
        // nom de fichier simple : empêche d'écrire ../ dans le chemin de l'image
        if ($v['image'] !== '' && !preg_match('/^[A-Za-z0-9_\-]+\.(svg|jpg|jpeg|png|webp)$/', $v['image'])) {
            $erreurs[] = "Nom d'image invalide (ex. golf.jpg).";
        }
        foreach (['image_secondaire', 'image_troisieme'] as $champ) {
            if (($v[$champ] ?? '') !== '' && !preg_match('/^[A-Za-z0-9_\-]+\.(svg|jpg|jpeg|png|webp)$/', $v[$champ])) {
                $erreurs[] = "Nom d'image secondaire invalide.";
            }
        }
        if (!ctype_digit((string) $v['remise_pct']) || (int) $v['remise_pct'] > 70) {
            $erreurs[] = 'La remise doit être comprise entre 0 et 70 %.';
        }
        if (!ctype_digit((string) $v['stock']) || (int) $v['stock'] < 0) {
            $erreurs[] = 'Le stock doit être un entier positif ou nul.';
        }
        return $erreurs;
    }
}
