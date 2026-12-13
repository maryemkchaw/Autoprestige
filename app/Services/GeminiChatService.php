<?php
class GeminiChatService
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/interactions';
    private const DEFAULT_MODEL = 'gemini-4-hydrogen';

    private string $apiKey;
    private string $model;

    public function __construct()
    {
        $fichierConfiguration = dirname(__DIR__, 2) . '/config/gemini.local.php';
        if (!is_file($fichierConfiguration)) {
            throw new GeminiChatException('Le chatbot Gemini n’est pas encore configuré.', 503);
        }

        $configuration = require $fichierConfiguration;
        if (!is_array($configuration)
            || !isset($configuration['api_key'])
            || !is_string($configuration['api_key'])
            || trim($configuration['api_key']) === '') {
            throw new GeminiChatException('La clé Gemini est absente de la configuration locale.', 503);
        }

        $this->apiKey = trim($configuration['api_key']);
        $model = $configuration['model'] ?? self::DEFAULT_MODEL;
        if (!is_string($model) || !preg_match('/^[A-Za-z0-9._-]+$/', $model)) {
            throw new GeminiChatException('Le modèle Gemini est invalide dans la configuration locale.', 503);
        }
        $this->model = $model;
    }

    public function repondre(string $question, array $voitures): string
    {
        if (!function_exists('curl_init')) {
            throw new GeminiChatException('L’extension cURL doit être activée dans PHP.', 503);
        }

        $instructions = $this->creerInstructions($voitures);
        $corps = json_encode([
            'model' => $this->model,
            'input' => $question,
            'system_instruction' => $instructions,
            'generation_config' => [
                'max_output_tokens' => 450,
                'thinking_level' => 'low',
            ],
            'store' => false,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if (!is_string($corps)) {
            throw new GeminiChatException('La requête Gemini n’a pas pu être préparée.', 503);
        }

        $curl = curl_init(self::ENDPOINT);
        if ($curl === false) {
            throw new GeminiChatException('Le chatbot Gemini est temporairement indisponible.', 502);
        }

        $optionsOk = curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Api-Revision: 2026-05-20',
                'x-goog-api-key: ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS => $corps,
        ]);
        if (!$optionsOk) {
            curl_close($curl);
            throw new GeminiChatException('Le chatbot Gemini est temporairement indisponible.', 502);
        }

        $reponse = curl_exec($curl);
        $codeHttp = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $codeCurl = curl_errno($curl);
        curl_close($curl);

        if (!is_string($reponse)) {
            error_log('Gemini chatbot connection failed (cURL ' . $codeCurl . ').');
            if ($codeCurl === CURLE_PEER_FAILED_VERIFICATION) {
                throw new GeminiChatException(
                    'La vérification du certificat TLS a échoué. Vérifiez le bundle CA et curl.cainfo dans le PHP d’Apache.',
                    503
                );
            }
            throw new GeminiChatException('Gemini ne répond pas pour le moment. Réessayez plus tard.', 502);
        }
        if ($codeHttp < 200 || $codeHttp >= 300) {
            error_log('Gemini API returned HTTP ' . $codeHttp . '.');
            if ($codeHttp === 401 || $codeHttp === 403) {
                throw new GeminiChatException('Vérifiez la clé et les autorisations Gemini dans la configuration locale.', 503);
            }
            if ($codeHttp === 429) {
                throw new GeminiChatException('La limite d’utilisation Gemini est atteinte. Réessayez plus tard.', 429);
            }
            throw new GeminiChatException('Gemini ne répond pas pour le moment. Réessayez plus tard.', 502);
        }

        try {
            $donnees = json_decode($reponse, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $erreur) {
            error_log('Gemini API returned invalid JSON.');
            throw new GeminiChatException('La réponse Gemini est invalide. Réessayez plus tard.', 502);
        }
        if (!is_array($donnees) || !isset($donnees['steps']) || !is_array($donnees['steps'])) {
            error_log('Gemini API response has no output steps.');
            throw new GeminiChatException('La réponse Gemini est invalide. Réessayez plus tard.', 502);
        }

        $textes = [];
        foreach ($donnees['steps'] as $etape) {
            if (!is_array($etape)
                || ($etape['type'] ?? '') !== 'model_output'
                || !isset($etape['content'])
                || !is_array($etape['content'])) {
                continue;
            }
            foreach ($etape['content'] as $contenu) {
                if (is_array($contenu)
                    && ($contenu['type'] ?? '') === 'text'
                    && isset($contenu['text'])
                    && is_string($contenu['text'])) {
                    $textes[] = $contenu['text'];
                }
            }
        }

        $texte = trim(implode("\n", $textes));
        if ($texte === '') {
            throw new GeminiChatException('Gemini n’a pas généré de réponse. Réessayez avec une autre question.', 502);
        }
        return $texte;
    }

    private function creerInstructions(array $voitures): string
    {
        $lignesCatalogue = [];
        foreach ($voitures as $voiture) {
            $lignesCatalogue[] = '- ' . $this->texteCatalogue($voiture['designation'] ?? '')
                . ' (' . $this->texteCatalogue($voiture['marque'] ?? '')
                . ', ' . $this->texteCatalogue($voiture['annee'] ?? '')
                . '), ' . number_format((int) ($voiture['prix'] ?? 0), 0, ',', ' ') . ' DT'
                . ', ' . number_format((int) ($voiture['kilometrage'] ?? 0), 0, ',', ' ') . ' km'
                . ', ' . $this->texteCatalogue($voiture['carburant'] ?? '')
                . ', caractéristiques : ' . $this->texteCatalogue($voiture['description'] ?? '');
        }

        return "Tu es l’assistant virtuel d’AutoPrestige, une concession automobile. Réponds en français, clairement et brièvement.\n"
            . "Réponds aux questions sur le catalogue, les demandes de véhicules et le fonctionnement du site. "
            . "Les visiteurs peuvent envoyer une demande; seul l’administrateur consulte, traite et confirme les commandes. "
            . "Aucun paiement n’est effectué en ligne.\n"
            . "Utilise uniquement les informations de catalogue fournies ci-dessous pour les modèles et les prix. "
            . "Ce catalogue n'est pas un inventaire de stock : ne prétends jamais qu'un véhicule est disponible ou indisponible. "
            . "N’invente jamais un prix, une remise, un financement, un modèle ou une caractéristique. "
            . "Si une information manque, invite la personne à contacter la concession.\n"
            . "Ne demande jamais de mot de passe, de données de paiement ou de clé secrète.\n\n"
            . "Données publiques réellement présentes dans le catalogue :\n" . implode("\n", $lignesCatalogue);
    }

    private function texteCatalogue($valeur): string
    {
        $texte = strip_tags((string) $valeur);
        $texte = preg_replace('/[\r\n\t]+/', ' ', $texte);
        return substr(trim((string) $texte), 0, 100);
    }
}
