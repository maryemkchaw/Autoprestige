<?php
// Connexion unique à la base (patron Singleton)
class Database
{
    private static Database $instance;   // l'unique instance
    private PDO $pdo;

    private function __construct()
    {
        $dsn = 'mysql:host=' . Config::DB_HOST
             . ';port=' . Config::DB_PORT
             . ';dbname=' . Config::DB_NAME
             . ';charset=' . Config::DB_CHARSET;
        $this->pdo = new PDO($dsn, Config::DB_USER, Config::DB_PASS);
        // Les erreurs SQL deviennent des exceptions PDOException
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        // Les résultats sont des tableaux associatifs par défaut
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    private function __clone() {}   // empêche la copie de l'instance

    public static function getInstance(): Database
    {
        if (!isset(self::$instance)) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }
}
