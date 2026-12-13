<?php
class CommandeController extends Controller
{
    public function creer(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=voiture&action=panier');
        }
        if (!isset($_SESSION['client']) || !is_array($_SESSION['client'])) {
            $this->redirect('index.php?controller=auth&action=connexion&msg=commande');
        }
        if (!csrf_is_valid($_POST['_token'] ?? null)) {
            $this->redirect('index.php?controller=voiture&action=panier&msg=securite');
        }

        $codes = isset($_SESSION['panier']) && is_array($_SESSION['panier'])
            ? array_keys($_SESSION['panier'])
            : [];
        if ($codes === []) {
            $this->redirect('index.php?controller=voiture&action=panier');
        }

        try {
            (new CommandeModel())->createFromPanier((int) $_SESSION['client']['code'], $codes);
        } catch (DomainException $erreur) {
            $this->redirect('index.php?controller=voiture&action=panier&msg=indisponible');
        }

        unset($_SESSION['panier']);
        $_SESSION['commande_envoyee'] = true;
        $this->redirect('index.php?controller=commande&action=confirmation');
    }

    public function confirmation(): void
    {
        $this->requireClient();
        if (!isset($_SESSION['commande_envoyee']) || $_SESSION['commande_envoyee'] !== true) {
            $this->redirect('index.php');
        }
        unset($_SESSION['commande_envoyee']);
        $this->render('commandes/confirmation', [
            'title' => 'Demande envoyée',
        ]);
    }

    public function mesCommandes(): void
    {
        $client = $this->requireClient();
        $model = new CommandeModel();
        $commandes = $model->findAllByClient((int) $client['code']);
        foreach ($commandes as &$commande) {
            $commande['lignes'] = $model->findLignes((int) $commande['code']);
        }
        unset($commande);

        $this->render('commandes/mes_commandes', [
            'title' => 'Mes commandes',
            'commandes' => $commandes,
        ]);
    }

    public function detail(): void
    {
        $client = $this->requireClient();
        $code = isset($_GET['code']) ? (int) $_GET['code'] : 0;
        $model = new CommandeModel();
        $commande = $model->findByClient($code, (int) $client['code']);
        if ($commande === null) {
            http_response_code(404);
            exit('Commande introuvable');
        }

        $this->render('commandes/detail', [
            'title' => 'Commande #' . $code,
            'commande' => $commande,
            'lignes' => $model->findLignes($code),
        ]);
    }

    public function laisserAvis(): void
    {
        $client = $this->requireClient();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=commande&action=mesCommandes');
        }

        $commandeCode = isset($_POST['commande']) ? (int) $_POST['commande'] : 0;
        $voitureCode = isset($_POST['voiture']) ? (int) $_POST['voiture'] : 0;
        $note = isset($_POST['note']) ? (int) $_POST['note'] : 0;
        $commentaire = isset($_POST['commentaire']) ? trim($_POST['commentaire']) : '';

        if (!csrf_is_valid($_POST['_token'] ?? null)
            || $note < 1
            || $note > 5
            || !(new CommandeModel())->findAchatConfirme($commandeCode, (int) $client['code'], $voitureCode)) {
            $this->redirect('index.php?controller=commande&action=detail&code=' . $commandeCode);
        }

        (new AvisModel())->createVoiture($voitureCode, (int) $client['code'], $note, $commentaire);
        $this->redirect('index.php?controller=commande&action=detail&code=' . $commandeCode . '&avis=ok');
    }

    public function noterSite(): void
    {
        $client = $this->requireClient();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=commande&action=mesCommandes');
        }

        $note = isset($_POST['note']) ? (int) $_POST['note'] : 0;
        $commentaire = isset($_POST['commentaire']) ? trim($_POST['commentaire']) : '';
        if (!csrf_is_valid($_POST['_token'] ?? null) || $note < 1 || $note > 5) {
            $this->redirect('index.php?controller=commande&action=mesCommandes');
        }

        (new AvisModel())->createSite((int) $client['code'], $note, $commentaire);
        $this->redirect('index.php?controller=commande&action=mesCommandes&avis=ok');
    }

    public function gestion(): void
    {
        $this->requireAdmin();
        $model = new CommandeModel();
        $commandes = $model->findAllWithClients();
        foreach ($commandes as &$commande) {
            $commande['lignes'] = $model->findLignes((int) $commande['code']);
        }
        unset($commande);

        $messages = [
            'confirmee'       => ['success', 'Commande confirmée et e-mail envoyé au client.'],
            'email'           => ['danger', 'La commande est confirmée, mais l’e-mail a échoué. Vérifiez la configuration et utilisez « Réessayer l’e-mail ».'],
            'email_envoi'     => ['warning', 'Aucun nouvel envoi n’a été lancé : vérifiez le statut actuel de l’e-mail.'],
            'email_suivi'     => ['warning', 'L’e-mail a été accepté par le serveur SMTP, mais son suivi en base n’a pas pu être enregistré. Ne le renvoyez pas sans vérification.'],
            'deja_confirmee'  => ['info', 'Cette commande a déjà été confirmée; aucun second e-mail n’a été déclenché.'],
            'annulee'         => ['success', 'La commande en attente a été annulée.'],
            'invalide'        => ['danger', 'Cette transition de statut n’est pas autorisée.'],
            'introuvable'     => ['warning', 'Commande introuvable.'],
            'securite'        => ['danger', 'Le formulaire a expiré. Rechargez la page et réessayez.'],
        ];
        $codeMessage = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';

        $this->render('commandes/gestion', [
            'title'     => 'Gestion des commandes',
            'commandes' => $commandes,
            'message'   => isset($messages[$codeMessage]) ? $messages[$codeMessage] : null,
        ]);
    }

    public function changerStatut(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=commande&action=gestion');
        }
        if (!csrf_is_valid($_POST['_token'] ?? null)) {
            $this->redirect('index.php?controller=commande&action=gestion&msg=securite');
        }

        $code = filter_var($_POST['code'] ?? null, FILTER_VALIDATE_INT);
        $statut = isset($_POST['statut']) && is_string($_POST['statut']) ? $_POST['statut'] : '';
        if ($code === false || $code < 1) {
            $this->redirect('index.php?controller=commande&action=gestion&msg=invalide');
        }

        $model = new CommandeModel();
        $commande = $model->find($code);
        if ($commande === null) {
            $this->redirect('index.php?controller=commande&action=gestion&msg=introuvable');
        }
        if (!in_array($statut, ['confirmee', 'annulee'], true)) {
            $this->redirect('index.php?controller=commande&action=gestion&msg=invalide');
        }

        if ($statut === 'annulee') {
            $this->redirect(
                'index.php?controller=commande&action=gestion&msg='
                . ($model->annulerEnAttente($code) ? 'annulee' : 'invalide')
            );
        }

        if ($commande['statut'] === 'confirmee') {
            $this->redirect('index.php?controller=commande&action=gestion&msg=deja_confirmee');
        }
        if (!$model->confirmerEnAttente($code)) {
            $this->redirect('index.php?controller=commande&action=gestion&msg=invalide');
        }
        $this->envoyerEmailConfirmation($model, $code);
    }

    public function reenvoyerEmail(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?controller=commande&action=gestion');
        }
        if (!csrf_is_valid($_POST['_token'] ?? null)) {
            $this->redirect('index.php?controller=commande&action=gestion&msg=securite');
        }

        $code = filter_var($_POST['code'] ?? null, FILTER_VALIDATE_INT);
        if ($code === false || $code < 1) {
            $this->redirect('index.php?controller=commande&action=gestion&msg=invalide');
        }

        $model = new CommandeModel();
        if (!$model->preparerNouvelEnvoi($code)) {
            $this->redirect('index.php?controller=commande&action=gestion&msg=email_envoi');
        }
        $this->envoyerEmailConfirmation($model, $code);
    }

    private function envoyerEmailConfirmation(CommandeModel $model, int $code): void
    {
        $details = $model->findForNotification($code);
        if ($details === null) {
            error_log('AutoPrestige could not load a confirmed order for its email notification.');
            $this->redirect('index.php?controller=commande&action=gestion&msg=email');
        }

        try {
            (new CommandeMailer())->envoyerConfirmation($details, $model->findLignes($code));
        } catch (CommandeMailerException $erreur) {
            error_log('AutoPrestige confirmation email failed: ' . $erreur->getMessage());
            try {
                if (!$model->marquerEmailEchoue($code, $erreur->getMessage())) {
                    error_log('AutoPrestige could not persist the failed confirmation email status.');
                }
            } catch (PDOException $baseErreur) {
                error_log('AutoPrestige could not persist the failed confirmation email status.');
            }
            $this->redirect('index.php?controller=commande&action=gestion&msg=email');
        }

        try {
            if (!$model->marquerEmailEnvoye($code)) {
                error_log('AutoPrestige could not persist the sent confirmation email status.');
                $this->redirect('index.php?controller=commande&action=gestion&msg=email_suivi');
            }
        } catch (PDOException $erreur) {
            error_log('AutoPrestige could not persist the sent confirmation email status.');
            $this->redirect('index.php?controller=commande&action=gestion&msg=email_suivi');
        }

        $this->redirect('index.php?controller=commande&action=gestion&msg=confirmee');
    }
}
