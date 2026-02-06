<?php
// Chargement du fichier .env
function loadDotEnv($paths = []){
    foreach((array)$paths as $path){
        if(!file_exists($path)) continue;
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach($lines as $line){
            $line = trim($line);
            if($line === '' || strpos($line, '#') === 0) continue;
            if(strpos($line, '=') === false) continue;
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if((strpos($value, '"') === 0 && strrpos($value, '"') === strlen($value)-1) ||
               (strpos($value, "'") === 0 && strrpos($value, "'") === strlen($value)-1)){
                $value = substr($value, 1, -1);
            }
            if(getenv($name) === false){
                putenv("$name=$value");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
        break;
    }
}

loadDotEnv([__DIR__.'/.env', __DIR__.'/../.env']);

$db_host = getenv('DB_HOST') ?: '127.0.0.1';
$db_port = getenv('DB_PORT') ?: '3307';
$db_name = getenv('DB_NAME') ?: 'Gestion_Academique';
$db_user = getenv('DB_USER') ?: 'admin';
$db_pass = getenv('DB_PASS') ?: 'MotDePasseAdmin123';
$db_charset = getenv('DB_CHARSET') ?: 'utf8mb4';

$dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset={$db_charset}";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$db_charset}"
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    die('Connexion à la base de données impossible : ' . $e->getMessage());
}

// Helper accessor for other scripts
if (!function_exists('get_pdo')) {
    function get_pdo() {
        global $pdo;
        return $pdo;
    }
}
