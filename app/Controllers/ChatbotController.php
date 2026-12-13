<?php
class ChatbotController extends Controller
{
    private const MAX_REQUESTS_PER_MINUTE = 12;

    public function repondre(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['erreur' => 'Méthode non autorisée.'], 405);
        }

        if (isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 8000) {
            $this->json(['erreur' => 'La requête est trop longue.'], 413);
        }
        $corps = file_get_contents('php://input');
        if (!is_string($corps) || strlen($corps) > 8000) {
            $this->json(['erreur' => 'La requête est trop longue.'], 413);
        }
        $donnees = json_decode($corps, true);
        if (!is_array($donnees)) {
            $this->json(['erreur' => 'Requête invalide.'], 400);
        }
        if (!csrf_is_valid($donnees['_token'] ?? null)) {
            $this->json(['erreur' => 'Rechargez la page avant de réessayer.'], 403);
        }
        if (!$this->respecteLimite()) {
            $this->json(['erreur' => 'Limite atteinte. Réessayez dans une minute.'], 429);
        }

        $action = isset($donnees['action']) && is_string($donnees['action'])
            ? $donnees['action']
            : 'question';

        try {
            $voitures = new VoitureModel();
            if ($action === 'choisir_voiture') {
                $code = filter_var($donnees['code'] ?? null, FILTER_VALIDATE_INT);
                if ($code === false || $code < 1) {
                    $this->json(['erreur' => 'Véhicule invalide.'], 422);
                }
                $this->choisirVoiture($voitures, $code);
            }
            if ($action === 'confirmer_commande') {
                $this->confirmerCommande($voitures);
            }
            if ($action === 'reprendre_commande') {
                $this->reprendreCommande($voitures);
            }
            if ($action === 'annuler_selection') {
                unset($_SESSION['chatbot_order']);
                $this->json(['reponse' => 'Sélection annulée. Vous pouvez choisir un autre véhicule.']);
            }
            if ($action !== 'question') {
                $this->json(['erreur' => 'Action inconnue.'], 400);
            }

            $question = isset($donnees['question']) && is_string($donnees['question'])
                ? trim($donnees['question'])
                : '';
            if ($question === '' || strlen($question) > 1000) {
                $this->json(['erreur' => 'Écrivez une question de 1 000 caractères maximum.'], 422);
            }
            $this->repondreQuestion($question, $voitures);
        } catch (PDOException $erreur) {
            error_log('AutoPrestige chatbot could not load public vehicle or order data.');
            $this->json(['erreur' => 'Le catalogue est temporairement indisponible.'], 503);
        }
    }

    private function repondreQuestion(string $question, VoitureModel $model): void
    {
        $voitures = $model->findAllWithMarque();
        $questionMinuscule = function_exists('mb_strtolower')
            ? mb_strtolower($question, 'UTF-8')
            : strtolower($question);
        if (preg_match(
            '/\b(ma|mes)\s+commandes?\b|\b(statut|état|etat|suivi)\b.{0,40}\bcommandes?\b|\bcommandes?\b.{0,40}\b(statut|état|etat|suivi)\b/ui',
            $question
        )) {
            $this->repondreSuiviCommandes();
        }
        if (isset($_SESSION['chatbot_order'])
            && preg_match('/\b(confirmer|confirme|valider|valide)\b/ui', $question)) {
            $this->confirmerCommande($model);
        }
        $achat = stripos($question, 'command') !== false
            || stripos($question, 'achet') !== false
            || stripos($question, 'achat') !== false
            || stripos($question, 'réserv') !== false
            || stripos($question, 'reserv') !== false
            || stripos($question, 'je prends') !== false
            || stripos($question, 'je souhaite') !== false;

        foreach ($voitures as $voiture) {
            if ($this->contient($questionMinuscule, $voiture['designation'])) {
                if ($achat) {
                    $this->selectionner($voiture);
                }
                $reponse = $this->detailsVoiture($voiture);
                if ($achat) {
                    $this->ajouterRecapitulatif($reponse, $voiture);
                } else {
                    $reponse['actions'] = [$this->actionChoisir($voiture)];
                }
                $this->json($reponse);
            }
        }

        if (preg_match('/\b(marque|marques)\b/ui', $question)) {
            $marques = array_values(array_unique(array_map(static function (array $voiture): string {
                return (string) $voiture['marque'];
            }, $voitures)));
            $this->json([
                'reponse' => $marques === []
                    ? 'Aucune marque n’est actuellement référencée dans le catalogue.'
                    : 'Marques présentes au catalogue : ' . implode(', ', $marques) . '.',
            ]);
        }

        $voituresMarque = array_values(array_filter($voitures, function (array $voiture) use ($questionMinuscule): bool {
            return $this->contient($questionMinuscule, $voiture['marque']);
        }));
        if ($voituresMarque !== []) {
            $this->json($this->reponseCatalogue($voituresMarque));
        }

        if (preg_match('/\b(commander|commande|acheter|achat|paiement|payer|procédure|procedure|étape|etape)\b/ui', $question)) {
            $this->json([
                'reponse' => 'Pour faire une demande, choisissez un véhicule ci-dessous puis confirmez le récapitulatif. Vous devez être connecté à votre compte client. La demande sera enregistrée « En attente »; l’équipe vérifiera la disponibilité et la confirmera depuis la concession. Aucun paiement n’est effectué en ligne.',
                'actions' => $this->actionsCatalogue($voitures),
            ]);
        }

        $questionCatalogue = preg_match(
            '/\b(voitures?|véhicules?|autos?|cars?|vehicles?|catalogues?|prix|tarifs?|coûts?|couts?|budget|combien|chers?|chères?|disponibles?|disponibilités?|disponibilites?|dispo|stock|en vente|available|availability|price|cost|carburants?|kilométrages?|kilometrages?|années?|annees?|modèles?|modeles?|models?)\b/ui',
            $question
        ) === 1;
        if ($questionCatalogue) {
            $this->json($this->reponseCatalogue($voitures));
        }

        if (preg_match('/\b(contact|téléphone|telephone|appeler|essai)\b/ui', $question)) {
            $this->json([
                'reponse' => 'Vous pouvez contacter AutoPrestige au +216 74 000 000. Pour un essai, l’équipe de la concession pourra vous renseigner sur les disponibilités.',
            ]);
        }

        try {
            $reponse = (new GeminiChatService())->repondre($question, $voitures);
            $this->json(['reponse' => $reponse]);
        } catch (GeminiChatException $erreur) {
            error_log('Gemini chatbot fallback failed (' . $erreur->getCode() . ').');
            $this->json([
                'reponse' => 'Je n’ai pas compris votre question. Vous pouvez me demander les véhicules du catalogue, un prix ou une caractéristique, ou comment envoyer une demande de commande.',
                'actions' => $this->actionsCatalogue($voitures),
            ]);
        }
    }

    private function choisirVoiture(VoitureModel $model, int $code): void
    {
        $voiture = $model->findWithMarque($code);
        if ($voiture === null) {
            $this->json(['erreur' => 'Ce véhicule ne figure plus dans le catalogue.'], 404);
        }
        $this->selectionner($voiture);
        $reponse = $this->detailsVoiture($voiture);
        $this->ajouterRecapitulatif($reponse, $voiture);
        $this->json($reponse);
    }

    private function selectionner(array $voiture): void
    {
        $_SESSION['chatbot_order'] = [
            'vehicle_code'   => (int) $voiture['code'],
            'order_code'     => null,
            'client_confirm' => isset($_SESSION['client']['code'])
                ? (int) $_SESSION['client']['code']
                : null,
        ];
    }

    private function ajouterRecapitulatif(array &$reponse, array $voiture): void
    {
        $reponse['reponse'] .= "\n\nRécapitulatif de la demande :\n"
            . $voiture['marque'] . ' ' . $voiture['designation'] . "\n"
            . 'Prix catalogue : ' . number_format((int) $voiture['prix'], 0, ',', ' ') . " DT\n";
        if (isset($_SESSION['client']) && is_array($_SESSION['client'])) {
            $reponse['reponse'] .= 'Client : ' . $_SESSION['client']['nom'] . "\n"
                . 'E-mail : ' . $_SESSION['client']['email'] . "\n";
        } else {
            $reponse['reponse'] .= "Client : les coordonnées du compte client seront utilisées après connexion.\n";
        }
        $reponse['reponse'] .=
            'Votre demande ne sera enregistrée qu’après votre confirmation et restera « En attente » jusqu’à validation de la disponibilité par la concession.';
        $reponse['actions'] = [
            ['type' => 'button', 'action' => 'confirmer_commande', 'label' => 'Confirmer ma demande'],
            ['type' => 'button', 'action' => 'annuler_selection', 'label' => 'Choisir un autre véhicule'],
        ];
    }

    private function confirmerCommande(VoitureModel $voitureModel): void
    {
        $selection = $_SESSION['chatbot_order'] ?? null;
        if (!is_array($selection) || !isset($selection['vehicle_code'])) {
            $this->json([
                'reponse' => 'Choisissez d’abord un véhicule dans le catalogue, puis je vous présenterai le récapitulatif.',
                'actions' => $this->actionsCatalogue($voitureModel->findAllWithMarque()),
            ]);
        }
        if (isset($selection['order_code']) && is_int($selection['order_code'])) {
            $this->json([
                'reponse' => 'Votre demande est déjà enregistrée sous le numéro #' . $selection['order_code']
                    . ' avec le statut « En attente ». L’administrateur doit encore vérifier la disponibilité et confirmer la commande.',
            ]);
        }
        if (isset($_SESSION['admin'])) {
            $this->json(['erreur' => 'Déconnectez-vous de l’espace administrateur pour passer une commande client.'], 403);
        }
        if (!isset($_SESSION['client']) || !is_array($_SESSION['client'])) {
            $this->json([
                'reponse' => 'Pour enregistrer cette demande, connectez-vous ou créez un compte client, puis revenez ici et confirmez à nouveau.',
                'actions' => [
                    ['type' => 'link', 'action' => 'connexion', 'label' => 'Se connecter'],
                    ['type' => 'link', 'action' => 'inscription', 'label' => 'Créer un compte'],
                ],
            ]);
        }

        $clientCode = (int) $_SESSION['client']['code'];
        if (($selection['client_confirm'] ?? null) !== $clientCode) {
            $codeVoiture = filter_var($selection['vehicle_code'], FILTER_VALIDATE_INT);
            $voiture = $codeVoiture === false || $codeVoiture < 1
                ? null
                : $voitureModel->findWithMarque($codeVoiture);
            if ($voiture === null) {
                unset($_SESSION['chatbot_order']);
                $this->json(['erreur' => 'Ce véhicule n’est plus présent dans le catalogue. Choisissez-en un autre.'], 409);
            }
            $_SESSION['chatbot_order']['client_confirm'] = $clientCode;
            $reponse = $this->detailsVoiture($voiture);
            $this->ajouterRecapitulatif($reponse, $voiture);
            $this->json($reponse);
        }

        $codeVoiture = filter_var($selection['vehicle_code'], FILTER_VALIDATE_INT);
        if ($codeVoiture === false || $codeVoiture < 1 || $voitureModel->findWithMarque($codeVoiture) === null) {
            unset($_SESSION['chatbot_order']);
            $this->json(['erreur' => 'Ce véhicule n’est plus présent dans le catalogue. Choisissez-en un autre.'], 409);
        }

        try {
            $codeCommande = (new CommandeModel())->createFromPanier(
                $clientCode,
                [$codeVoiture]
            );
        } catch (DomainException $erreur) {
            unset($_SESSION['chatbot_order']);
            $this->json(['erreur' => 'Le véhicule n’est plus présent dans le catalogue. Choisissez-en un autre.'], 409);
        }

        $_SESSION['chatbot_order']['order_code'] = $codeCommande;
        $this->json([
            'reponse' => 'Votre demande a bien été reçue sous le numéro #' . $codeCommande
                . '. Son statut est « En attente » : la concession doit encore vérifier la disponibilité et confirmer la commande. Aucun paiement n’a été effectué.',
        ]);
    }

    private function reprendreCommande(VoitureModel $voitureModel): void
    {
        $selection = $_SESSION['chatbot_order'] ?? null;
        if (!is_array($selection) || !isset($selection['vehicle_code'])) {
            $this->json(['reponse' => 'Aucune demande de commande n’est en cours.']);
        }
        if (isset($selection['order_code']) && is_int($selection['order_code'])) {
            $this->json([
                'reponse' => 'Votre demande est enregistrée sous le numéro #' . $selection['order_code']
                    . ' avec le statut « En attente ». L’administrateur doit encore vérifier la disponibilité et confirmer la commande.',
            ]);
        }

        $codeVoiture = filter_var($selection['vehicle_code'], FILTER_VALIDATE_INT);
        $voiture = $codeVoiture === false || $codeVoiture < 1
            ? null
            : $voitureModel->findWithMarque($codeVoiture);
        if ($voiture === null) {
            unset($_SESSION['chatbot_order']);
            $this->json(['erreur' => 'Ce véhicule n’est plus présent dans le catalogue. Choisissez-en un autre.'], 409);
        }

        if (isset($_SESSION['client']['code'])) {
            $_SESSION['chatbot_order']['client_confirm'] = (int) $_SESSION['client']['code'];
        }
        $reponse = $this->detailsVoiture($voiture);
        $this->ajouterRecapitulatif($reponse, $voiture);
        $this->json($reponse);
    }

    private function repondreSuiviCommandes(): void
    {
        if (!isset($_SESSION['client']) || !is_array($_SESSION['client'])) {
            $this->json([
                'reponse' => 'Connectez-vous à votre compte client pour consulter le statut de vos commandes.',
                'actions' => [
                    ['type' => 'link', 'action' => 'connexion', 'label' => 'Se connecter'],
                    ['type' => 'link', 'action' => 'inscription', 'label' => 'Créer un compte'],
                ],
            ]);
        }
        $clientCode = filter_var($_SESSION['client']['code'] ?? null, FILTER_VALIDATE_INT);
        if ($clientCode === false || $clientCode < 1) {
            $this->json(['erreur' => 'La session client a expiré. Reconnectez-vous.'], 401);
        }

        $model = new CommandeModel();
        $commandes = $model->findRecentByClient($clientCode);
        if ($commandes === []) {
            $this->json(['reponse' => 'Aucune commande n’est enregistrée sur votre compte client.']);
        }

        $libellesStatut = [
            'en_attente' => 'En attente — la concession doit vérifier la disponibilité.',
            'confirmee'  => 'Confirmée par la concession.',
            'annulee'    => 'Annulée.',
        ];
        $lignesReponse = [];
        foreach ($commandes as $commande) {
            $vehicules = array_map(static function (array $ligne): string {
                return (string) $ligne['designation_complete'];
            }, $model->findLignes((int) $commande['code']));
            $lignesReponse[] = 'Commande #' . (int) $commande['code'] . ' — '
                . ($libellesStatut[$commande['statut']] ?? 'Statut non reconnu.')
                . "\nVéhicule(s) : " . ($vehicules === [] ? 'non renseigné' : implode(', ', $vehicules))
                . "\nTotal : " . number_format((int) $commande['total'], 0, ',', ' ') . ' DT'
                . "\nCréée le : " . date('d/m/Y H:i', strtotime($commande['created_at']));
            if ($commande['email_status'] === 'echec') {
                $lignesReponse[] = 'L’e-mail de confirmation de cette commande n’a pas pu être envoyé; la commande reste enregistrée.';
            } elseif ($commande['email_status'] === 'envoye' && $commande['email_sent_at'] !== null) {
                $lignesReponse[] = 'E-mail de confirmation envoyé le '
                    . date('d/m/Y H:i', strtotime($commande['email_sent_at'])) . '.';
            }
        }

        $this->json([
            'reponse' => "Voici le statut de vos commandes les plus récentes :\n\n"
                . implode("\n\n", $lignesReponse),
        ]);
    }

    private function detailsVoiture(array $voiture): array
    {
        $description = trim(strip_tags((string) ($voiture['description'] ?? '')));
        $reponse = $voiture['marque'] . ' ' . $voiture['designation']
            . ' (' . $voiture['annee'] . ")\n"
            . 'Prix catalogue : ' . number_format((int) $voiture['prix'], 0, ',', ' ') . " DT\n"
            . 'Kilométrage : ' . number_format((int) $voiture['kilometrage'], 0, ',', ' ') . " km\n"
            . 'Carburant : ' . $voiture['carburant'];
        if ($description !== '') {
            $reponse .= "\nCaractéristiques : " . $description;
        }
        $reponse .= "\nLa disponibilité réelle doit être confirmée par la concession.";

        return [
            'reponse' => $reponse,
            'actions' => [$this->actionChoisir($voiture)],
        ];
    }

    private function reponseCatalogue(array $voitures): array
    {
        $lignes = [];
        foreach ($voitures as $voiture) {
            $lignes[] = '- ' . $voiture['marque'] . ' ' . $voiture['designation']
                . ' — ' . number_format((int) $voiture['prix'], 0, ',', ' ') . ' DT';
        }
        return [
            'reponse' => ($lignes === []
                ? 'Aucun véhicule n’est actuellement référencé dans le catalogue.'
                : "Voici les véhicules référencés au catalogue avec leurs prix :\n" . implode("\n", $lignes))
                . "\nLa présence au catalogue ne garantit pas la disponibilité; elle doit être confirmée par la concession.",
            'actions' => $this->actionsCatalogue($voitures),
        ];
    }

    private function actionsCatalogue(array $voitures): array
    {
        $actions = [];
        foreach ($voitures as $voiture) {
            $actions[] = $this->actionChoisir($voiture);
        }
        return $actions;
    }

    private function actionChoisir(array $voiture): array
    {
        return [
            'type'   => 'button',
            'action' => 'choisir_voiture',
            'code'   => (int) $voiture['code'],
            'label'  => 'Choisir ' . $voiture['marque'] . ' ' . $voiture['designation']
                . ' — ' . number_format((int) $voiture['prix'], 0, ',', ' ') . ' DT',
        ];
    }

    private function contient(string $texteMinuscule, string $recherche): bool
    {
        $recherche = function_exists('mb_strtolower')
            ? mb_strtolower($recherche, 'UTF-8')
            : strtolower($recherche);
        return $recherche !== '' && (function_exists('mb_strpos')
            ? mb_strpos($texteMinuscule, $recherche, 0, 'UTF-8') !== false
            : strpos($texteMinuscule, $recherche) !== false);
    }

    private function respecteLimite(): bool
    {
        $maintenant = time();
        $limite = isset($_SESSION['chatbot_limite']) && is_array($_SESSION['chatbot_limite'])
            ? $_SESSION['chatbot_limite']
            : [];
        $debut = isset($limite['debut']) && is_int($limite['debut']) ? $limite['debut'] : 0;
        $nombre = isset($limite['nombre']) && is_int($limite['nombre']) ? $limite['nombre'] : 0;

        if ($debut <= 0 || $maintenant - $debut >= 60) {
            $debut = $maintenant;
            $nombre = 0;
        }
        if ($nombre >= self::MAX_REQUESTS_PER_MINUTE) {
            return false;
        }

        $_SESSION['chatbot_limite'] = [
            'debut'  => $debut,
            'nombre' => $nombre + 1,
        ];
        return true;
    }
}
