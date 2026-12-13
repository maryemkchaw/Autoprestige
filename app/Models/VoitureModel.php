<?php
class VoitureModel extends Model
{
    protected string $table = 'voiture';
    protected string $primaryKey = 'code';

    // Requête de base : une voiture avec le nom de sa marque
    private const SELECT = "SELECT v.*, m.nom AS marque
                            FROM voiture v
                            JOIN marque m ON v.code_marque = m.code";

    public function findAllWithMarque(): array
    {
        return $this->avecImagesLocales($this->db->query(self::SELECT . " ORDER BY v.code DESC")->fetchAll());
    }

    public function findStatsProduits(): array
    {
        $produits = $this->db->query(
            'SELECT v.*, m.nom AS marque,
                    COALESCE(vendus.nombre, 0) AS vendus,
                    COALESCE(annules.nombre, 0) AS annulations,
                    COALESCE(avis.moyenne, 0) AS moyenne,
                    COALESCE(avis.nombre, 0) AS nombre_avis
             FROM voiture v
             JOIN marque m ON m.code = v.code_marque
             LEFT JOIN (
                 SELECT l.voiture_code, COUNT(*) AS nombre
                 FROM ligne_commande l JOIN commande c ON c.code = l.commande_code
                 WHERE c.statut = "confirmee" GROUP BY l.voiture_code
             ) vendus ON vendus.voiture_code = v.code
             LEFT JOIN (
                 SELECT l.voiture_code, COUNT(*) AS nombre
                 FROM ligne_commande l JOIN commande c ON c.code = l.commande_code
                 WHERE c.statut = "annulee" GROUP BY l.voiture_code
             ) annules ON annules.voiture_code = v.code
             LEFT JOIN (
                 SELECT voiture_code, AVG(note) AS moyenne, COUNT(*) AS nombre
                 FROM avis_voiture GROUP BY voiture_code
             ) avis ON avis.voiture_code = v.code
             ORDER BY COALESCE(avis.moyenne, 0) DESC, COALESCE(vendus.nombre, 0) DESC'
        )->fetchAll();
        return $this->avecImagesLocales($produits);
    }

    public function findWithMarque(int $code): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . " WHERE v.code = :code");
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->avecImageLocale($row);
    }

    public function findByCodesWithMarque(array $codes): array
    {
        $codes = array_values(array_filter(array_unique(array_map('intval', $codes)), function (int $code): bool {
            return $code > 0;
        }));
        if ($codes === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($codes as $index => $code) {
            $placeholder = ':code' . $index;
            $placeholders[] = $placeholder;
            $params['code' . $index] = $code;
        }

        $sql = self::SELECT . ' WHERE v.code IN (' . implode(', ', $placeholders) . ') ORDER BY v.code DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $this->avecImagesLocales($stmt->fetchAll());
    }

    // Filtre du catalogue (utilisé par l'AJAX) : par marque et/ou par mot-clé
    public function filtrer(int $codeMarque, string $motCle): array
    {
        $conditions = [];
        $params = [];

        if ($codeMarque > 0) {
            $conditions[] = "v.code_marque = :marque";
            $params['marque'] = $codeMarque;
        }
        if ($motCle !== '') {
            $conditions[] = "v.designation LIKE :mot";
            $params['mot'] = '%' . $motCle . '%';
        }

        $sql = self::SELECT;
        if (count($conditions) > 0) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        $sql .= " ORDER BY v.code DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $this->avecImagesLocales($stmt->fetchAll());
    }

    /** Utilise la photo locale disponible quand la base contient une ancienne extension. */
    private function avecImagesLocales(array $voitures): array
    {
        return array_map([$this, 'avecImageLocale'], $voitures);
    }

    private function avecImageLocale(array $voiture): array
    {
        $nom = basename((string) ($voiture['image'] ?? ''));
        $dossier = dirname(__DIR__, 2) . '/public/assets/img/cars/';

        if ($nom !== '' && is_file($dossier . $nom)) {
            return $voiture;
        }

        $nomImage = strtolower((string) ($voiture['designation'] ?? ''));
        $fallback = '';
        if (str_contains($nomImage, 'passat') || str_contains($nomImage, 'volkswagen')) {
            $fallback = 'volkswagen-golf.jpg';
        } elseif (str_contains($nomImage, 'megane') || str_contains($nomImage, 'renault')) {
            $fallback = 'renault-captur.jpg';
        } elseif (str_contains($nomImage, '308')) {
            $fallback = 'peugeot-208.jpg';
        } elseif (str_contains($nomImage, 'i4') || str_contains($nomImage, 'bmw')) {
            $fallback = 'bmw-serie3.jpg';
        } elseif (str_contains($nomImage, 'model s') || str_contains($nomImage, 'tesla')) {
            $fallback = 'tesla-model3.jpg';
        } elseif (str_contains($nomImage, 'q3') || str_contains($nomImage, 'audi')) {
            $fallback = 'audi-a3.jpg';
        }

        if ($fallback !== '' && is_file($dossier . $fallback)) {
            $voiture['image'] = $fallback;
            return $voiture;
        }

        $extension = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
        $base = pathinfo($nom, PATHINFO_FILENAME);
        if ($base !== '' && in_array($extension, ['svg', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            foreach (['jpg', 'jpeg', 'png', 'webp', 'svg'] as $candidate) {
                if (is_file($dossier . $base . '.' . $candidate)) {
                    $voiture['image'] = $base . '.' . $candidate;
                    break;
                }
            }
        }

        return $voiture;
    }
}
