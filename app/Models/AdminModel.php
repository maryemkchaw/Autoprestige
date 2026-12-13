<?php
class AdminModel extends Model
{
    protected string $table = 'admin';
    protected string $primaryKey = 'code';

    // Retrouve un administrateur à partir de son login (requête préparée)
    public function findByLogin(string $login): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM admin WHERE login = :login");
        $stmt->execute(['login' => $login]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }
}
