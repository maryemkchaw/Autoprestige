<?php
class ClientModel extends Model
{
    protected string $table = 'client';
    protected string $primaryKey = 'code';

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM client WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $client = $stmt->fetch();
        return $client === false ? null : $client;
    }

    public function createClient(string $nom, string $email, string $passwordHash): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO client (nom, email, password) VALUES (:nom, :email, :password)'
        );
        $stmt->execute([
            'nom'      => $nom,
            'email'    => $email,
            'password' => $passwordHash,
        ]);
        return (int) $this->db->lastInsertId();
    }
}
