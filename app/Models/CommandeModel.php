<?php
class CommandeModel extends Model
{
    protected string $table = 'commande';
    protected string $primaryKey = 'code';

    public function createFromPanier(int $clientCode, array $codes): int
    {
        $codes = array_values(array_filter(array_unique(array_map('intval', $codes)), function (int $code): bool {
            return $code > 0;
        }));
        if ($codes === []) {
            throw new InvalidArgumentException('Le panier est vide.');
        }

        $this->db->beginTransaction();
        try {
            $placeholders = implode(', ', array_fill(0, count($codes), '?'));
            $stmt = $this->db->prepare(
                'SELECT v.code, v.designation, m.nom AS marque, v.prix, v.remise_pct, v.stock, v.image
                 FROM voiture v
                 JOIN marque m ON m.code = v.code_marque
                 WHERE v.code IN (' . $placeholders . ') FOR UPDATE'
            );
            $stmt->execute($codes);
            $voitures = $stmt->fetchAll();

            if (count($voitures) !== count($codes)) {
                throw new DomainException('Un ou plusieurs véhicules du panier ne sont plus disponibles.');
            }
            foreach ($voitures as $voiture) {
                if ((int) ($voiture['stock'] ?? 0) < 1) {
                    throw new DomainException('Un véhicule sélectionné est actuellement en rupture de stock.');
                }
            }

            $total = array_sum(array_map(function (array $voiture): int {
                $remise = max(0, min(70, (int) ($voiture['remise_pct'] ?? 0)));
                return $remise > 0
                    ? (int) round((int) $voiture['prix'] * (100 - $remise) / 100)
                    : (int) $voiture['prix'];
            }, $voitures));
            $stmt = $this->db->prepare(
                "INSERT INTO commande (client_code, total, statut) VALUES (:client, :total, 'en_attente')"
            );
            $stmt->execute(['client' => $clientCode, 'total' => $total]);
            $commandeCode = (int) $this->db->lastInsertId();

            $stmtLigne = $this->db->prepare(
                'INSERT INTO ligne_commande (commande_code, voiture_code, marque, designation, prix, image)
                 VALUES (:commande, :voiture, :marque, :designation, :prix, :image)'
            );
            foreach ($voitures as $voiture) {
                $stmtLigne->execute([
                    'commande'    => $commandeCode,
                    'voiture'     => $voiture['code'],
                    'marque'      => $voiture['marque'],
                    'designation' => $voiture['designation'],
                    'prix'        => (function () use ($voiture): int {
                        $remise = max(0, min(70, (int) ($voiture['remise_pct'] ?? 0)));
                        return $remise > 0
                            ? (int) round((int) $voiture['prix'] * (100 - $remise) / 100)
                            : (int) $voiture['prix'];
                    })(),
                    'image'       => $voiture['image'],
                ]);
            }

            $this->db->commit();
            return $commandeCode;
        } catch (Throwable $erreur) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $erreur;
        }
    }

    public function findAllWithClients(): array
    {
        $sql = 'SELECT c.*, cl.nom AS client_nom, cl.email AS client_email, COUNT(l.code) AS nombre_articles
                FROM commande c
                JOIN client cl ON cl.code = c.client_code
                LEFT JOIN ligne_commande l ON l.commande_code = c.code
                GROUP BY c.code, cl.nom, cl.email
                ORDER BY c.created_at DESC, c.code DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function countByStatus(string $statut): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM commande WHERE statut = :statut');
        $stmt->execute(['statut' => $statut]);
        return (int) $stmt->fetchColumn();
    }

    public function countVendus(): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(l.code)
             FROM ligne_commande l
             JOIN commande c ON c.code = l.commande_code
             WHERE c.statut = "confirmee"'
        )->fetchColumn();
    }

    public function sumConfirme(): int
    {
        $montant = (int) $this->db->query(
            'SELECT COALESCE(SUM(l.prix), 0)
             FROM ligne_commande l
             JOIN commande c ON c.code = l.commande_code
             WHERE c.statut = "confirmee"'
        )->fetchColumn();
        return (int) round($montant / 1000);
    }

    public function findRecentWithClients(int $limit = 6): array
    {
        $limit = max(1, min($limit, 20));
        $stmt = $this->db->prepare(
            'SELECT c.*, cl.nom AS client_nom, cl.email AS client_email, COUNT(l.code) AS nombre_articles
             FROM commande c
             JOIN client cl ON cl.code = c.client_code
             LEFT JOIN ligne_commande l ON l.commande_code = c.code
             GROUP BY c.code, cl.nom, cl.email
             ORDER BY c.created_at DESC, c.code DESC
             LIMIT :limite'
        );
        $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findRecentByClient(int $clientCode, int $limit = 5): array
    {
        $limit = max(1, min($limit, 10));
        $stmt = $this->db->prepare(
            'SELECT code, total, statut, created_at, confirmed_at, email_status, email_sent_at
             FROM commande
             WHERE client_code = :client
             ORDER BY created_at DESC, code DESC
             LIMIT :limite'
        );
        $stmt->bindValue(':client', $clientCode, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findAllByClient(int $clientCode): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, COUNT(l.code) AS nombre_articles
             FROM commande c
             LEFT JOIN ligne_commande l ON l.commande_code = c.code
             WHERE c.client_code = :client
             GROUP BY c.code
             ORDER BY c.created_at DESC, c.code DESC'
        );
        $stmt->execute(['client' => $clientCode]);
        return $stmt->fetchAll();
    }

    public function findByClient(int $commandeCode, int $clientCode): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM commande
             WHERE code = :code AND client_code = :client'
        );
        $stmt->execute(['code' => $commandeCode, 'client' => $clientCode]);
        $commande = $stmt->fetch();
        return $commande === false ? null : $commande;
    }

    public function findAchatConfirme(int $commandeCode, int $clientCode, int $voitureCode): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.code
             FROM commande c
             JOIN ligne_commande l ON l.commande_code = c.code
             WHERE c.code = :commande
               AND c.client_code = :client
               AND c.statut = "confirmee"
               AND l.voiture_code = :voiture
             LIMIT 1'
        );
        $stmt->execute([
            'commande' => $commandeCode,
            'client' => $clientCode,
            'voiture' => $voitureCode,
        ]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findForNotification(int $commandeCode): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, cl.nom AS client_nom, cl.email AS client_email
             FROM commande c
             JOIN client cl ON cl.code = c.client_code
             WHERE c.code = :code'
        );
        $stmt->execute(['code' => $commandeCode]);
        $commande = $stmt->fetch();
        return $commande === false ? null : $commande;
    }

    public function confirmerEnAttente(int $commandeCode): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE commande
             SET statut = 'confirmee',
                 confirmed_at = CURRENT_TIMESTAMP,
                 email_status = 'en_cours',
                 email_attempts = email_attempts + 1,
                 email_last_error = NULL
             WHERE code = :code AND statut = 'en_attente' AND email_status = 'non_envoye'"
        );
        $stmt->execute(['code' => $commandeCode]);
        return $stmt->rowCount() === 1;
    }

    public function preparerNouvelEnvoi(int $commandeCode): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE commande
             SET email_status = 'en_cours',
                 email_attempts = email_attempts + 1,
                 email_last_error = NULL
             WHERE code = :code AND statut = 'confirmee' AND email_status = 'echec'"
        );
        $stmt->execute(['code' => $commandeCode]);
        return $stmt->rowCount() === 1;
    }

    public function marquerEmailEnvoye(int $commandeCode): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE commande
             SET email_status = 'envoye',
                 email_sent_at = CURRENT_TIMESTAMP,
                 email_last_error = NULL
             WHERE code = :code AND email_status = 'en_cours'"
        );
        $stmt->execute(['code' => $commandeCode]);
        return $stmt->rowCount() === 1;
    }

    public function marquerEmailEchoue(int $commandeCode, string $erreur): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE commande
             SET email_status = 'echec', email_last_error = :erreur
             WHERE code = :code AND email_status = 'en_cours'"
        );
        $stmt->execute([
            'code'   => $commandeCode,
            'erreur' => substr($erreur, 0, 2000),
        ]);
        return $stmt->rowCount() === 1;
    }

    public function findLignes(int $commandeCode): array
    {
        $stmt = $this->db->prepare(
            "SELECT voiture_code, marque, designation,
                    CASE
                        WHEN marque IS NULL OR marque = '' THEN designation
                        WHEN LOWER(LEFT(designation, CHAR_LENGTH(marque))) = LOWER(marque) THEN designation
                        ELSE CONCAT(marque, ' ', designation)
                    END AS designation_complete,
                    prix, image
             FROM ligne_commande
             WHERE commande_code = :commande ORDER BY code"
        );
        $stmt->execute(['commande' => $commandeCode]);
        return $stmt->fetchAll();
    }

    public function annulerEnAttente(int $commandeCode): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE commande SET statut = 'annulee'
             WHERE code = :code AND statut = 'en_attente'"
        );
        $stmt->execute(['code' => $commandeCode]);
        return $stmt->rowCount() === 1;
    }
}
