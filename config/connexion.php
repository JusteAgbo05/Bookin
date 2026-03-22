<?php
// config/connexion.php — Version production InfinityFree
// ══════════════════════════════════════════════════════════
//  ⚙️  INFOS FOURNIES PAR INFINITYFREE
//  (Panneau de contrôle → MySQL Databases)
// ══════════════════════════════════════════════════════════
define('DB_HOST',    'sql101.infinityfree.com');  // ← hôte MySQL InfinityFree
define('DB_NAME',    'if0_41446785_bibliotheque'); // ← nom de ta base
define('DB_USER',    'if0_41446785');              // ← ton utilisateur MySQL
define('DB_PASS',    'Se@djro05');   // ← ton mot de passe MySQL
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("DB Error: " . $e->getMessage());
            die("Erreur de connexion à la base de données.");
        }
    }
    return $pdo;
}