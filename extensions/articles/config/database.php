<?php
declare(strict_types=1);

/**
 * Connexion PDO du module (singleton).
 * XAMPP : utilisateur « root » sans mot de passe.
 * Intégration : si l'équipe a déjà un config/database.php avec Database::getConnexion(),
 * remplacer le contenu de ce fichier par un simple require vers celui de l'équipe.
 */
final class Database
{
    private const HOST = 'localhost';
    private const NAME = 'vitacare';
    private const USER = 'root';
    private const PASS = '';

    private static ?PDO $pdo = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=' . self::HOST . ';dbname=' . self::NAME . ';charset=utf8mb4',
                    self::USER,
                    self::PASS,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } catch (PDOException $e) {
                http_response_code(500);
                die('Erreur de connexion à la base de données.');
            }
        }
        return self::$pdo;
    }
}
