<?php
// Exception dédiée : la base de données est injoignable ou mal configurée
class ConnexionException extends RuntimeException {}

// Connexion PDO à MySQL (base foodloop_db)
class config {
    // Mettre false en production : les détails techniques ne sont plus affichés
    public const DEBUG = true;

    // Paramètres MySQL (XAMPP / WAMP : root sans mot de passe ; MAMP : port 8889, mot de passe root)
    public const HOST = 'localhost';
    public const PORT = 3306;
    public const DBNAME = 'foodloop_db';
    public const USERNAME = 'root';
    public const PASSWORD = '';

    private static $pdo = null;

    public static function getConnexion(): PDO {
        if (self::$pdo === null) {
            try {
                $dsn = 'mysql:host=' . self::HOST . ';port=' . self::PORT . ';dbname=' . self::DBNAME . ';charset=utf8mb4';
                $pdo = new PDO($dsn, self::USERNAME, self::PASSWORD, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                $pdo->exec("SET NAMES utf8mb4");
                self::$pdo = $pdo;
            } catch (PDOException $e) {
                throw new ConnexionException(self::expliquer($e), 0, $e);
            }
        }
        return self::$pdo;
    }

    // Transforme une erreur de connexion en message compréhensible
    public static function expliquer(PDOException $e): string {
        $code = (int)($e->errorInfo[1] ?? $e->getCode());
        switch ($code) {
            case 1049:
                return "La base « " . self::DBNAME . " » n'existe pas. Importez le fichier database.sql dans phpMyAdmin.";
            case 1045:
                return "MySQL refuse l'accès : vérifiez USERNAME et PASSWORD dans config.php.";
            case 2002:
                return "Impossible de joindre MySQL (" . self::HOST . ":" . self::PORT . "). Démarrez MySQL dans XAMPP/WAMP.";
            case 2054:
                return "Méthode d'authentification MySQL non prise en charge par cette version de PHP.";
            default:
                return "Connexion à la base de données impossible (code $code).";
        }
    }
}
