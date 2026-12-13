<?php
class AvisModel extends Model
{
    public function createVoiture(int $voitureCode, int $clientCode, int $note, string $commentaire): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO avis_voiture (voiture_code, client_code, note, commentaire)
             VALUES (:voiture, :client, :note, :commentaire)
             ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire), created_at = CURRENT_TIMESTAMP'
        );
        return $stmt->execute([
            'voiture' => $voitureCode,
            'client' => $clientCode,
            'note' => $note,
            'commentaire' => $commentaire,
        ]);
    }

    public function createSite(int $clientCode, int $note, string $commentaire): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO avis_site (client_code, note, commentaire)
             VALUES (:client, :note, :commentaire)
             ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire), created_at = CURRENT_TIMESTAMP'
        );
        return $stmt->execute([
            'client' => $clientCode,
            'note' => $note,
            'commentaire' => $commentaire,
        ]);
    }

    public function findVoitureStats(int $voitureCode): array
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) AS nombre, COALESCE(AVG(note), 0) AS moyenne
             FROM avis_voiture WHERE voiture_code = :voiture'
        );
        $stmt->execute(['voiture' => $voitureCode]);
        return $stmt->fetch();
    }

    public function findSiteStats(): array
    {
        return $this->db->query(
            'SELECT COUNT(*) AS nombre, COALESCE(AVG(note), 0) AS moyenne
             FROM avis_site'
        )->fetch();
    }

    public function findVoitureAvis(int $voitureCode): array
    {
        $stmt = $this->db->prepare(
            'SELECT av.*, c.nom AS client_nom
             FROM avis_voiture av JOIN client c ON c.code = av.client_code
             WHERE av.voiture_code = :voiture
             ORDER BY av.created_at DESC'
        );
        $stmt->execute(['voiture' => $voitureCode]);
        return $stmt->fetchAll();
    }

    public function findSiteAvis(int $limit = 6): array
    {
        $limit = max(1, min($limit, 20));
        $stmt = $this->db->prepare(
            'SELECT av.*, c.nom AS client_nom
             FROM avis_site av JOIN client c ON c.code = av.client_code
             ORDER BY av.created_at DESC LIMIT :limite'
        );
        $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findClassement(): array
    {
        return $this->db->query(
            'SELECT v.code, v.designation, m.nom AS marque, v.image,
                    COUNT(av.code) AS nombre_avis,
                    COALESCE(AVG(av.note), 0) AS moyenne
             FROM voiture v
             JOIN marque m ON m.code = v.code_marque
             LEFT JOIN avis_voiture av ON av.voiture_code = v.code
             GROUP BY v.code, v.designation, m.nom, v.image
             ORDER BY moyenne DESC, nombre_avis DESC, v.code DESC'
        )->fetchAll();
    }
}
