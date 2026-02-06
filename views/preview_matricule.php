<?php
require_once __DIR__ . '/../config/database.php';

$niveau = $_GET['niveau'] ?? '';

if (!in_array($niveau, ['Licence 1','Licence 2','Licence 3'])) {
    exit('—');
}

function genererMatricule(PDO $pdo, string $niveau): string
{
    $stmt = $pdo->prepare("
        SELECT matricule 
        FROM etudiant 
        WHERE niveau = ?
        ORDER BY matricule DESC 
        LIMIT 1
    ");
    $stmt->execute([$niveau]);
    $last = $stmt->fetchColumn();

    if ($last) {
        $num = (int) substr($last, 3) + 1;
    } else {
        $prefix = $niveau === 'Licence 1' ? '1' : ($niveau === 'Licence 2' ? '2' : '3');
        $num = (int) ($prefix . '001');
    }

    return 'ETU' . $num;
}

echo genererMatricule($pdo, $niveau);
