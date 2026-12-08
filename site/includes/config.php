<?php
declare(strict_types=1);

/**
 * Configuration de la connexion à la base de données Akademia.
 *
 * Les valeurs peuvent être surchargées par des variables d'environnement
 * (utile en production) ; sinon les valeurs par défaut ci-dessous sont utilisées.
 */

define('DB_HOTE', getenv('DB_HOTE') ?: '127.0.0.1');
define('DB_PORT', (int) (getenv('DB_PORT') ?: 3306));
define('DB_NOM', getenv('DB_NOM') ?: 'akademie');
define('DB_UTILISATEUR', getenv('DB_UTILISATEUR') ?: 'root');
define('DB_MOT_DE_PASSE', getenv('DB_MOT_DE_PASSE') ?: '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Retourne une connexion PDO unique (réutilisée pendant la requête).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        DB_HOTE,
        DB_PORT,
        DB_NOM,
        DB_CHARSET
    );

    try {
        $pdo = new PDO($dsn, DB_UTILISATEUR, DB_MOT_DE_PASSE, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $exception) {
        throw new RuntimeException(
            'Connexion à la base de données impossible : ' . $exception->getMessage(),
            (int) $exception->getCode(),
            $exception
        );
    }

    return $pdo;
}
