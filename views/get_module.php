<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['ENSEIGNANT', 'ADMIN']);
require_once __DIR__ . '/../config/database.php';

// Récupération de la classe depuis GET
$classeNom = $_GET['classe'] ?? null;

if (!$classeNom) {
    echo json_encode([]);
    exit;
}

try {
    // Récupérer uniquement les matières assignées à cette classe via classe_matiere
    $stmt = $pdo->prepare("
        SELECT m.nom_matiere
        FROM matiere m
        INNER JOIN classe_matiere cm ON cm.id_matiere = m.id_matiere
        INNER JOIN classe c ON c.id_classe = cm.id_classe
        WHERE c.nom_classe = ?
        ORDER BY m.nom_matiere ASC
    ");
    $stmt->execute([$classeNom]);
    $modules = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode($modules);

} catch (Exception $e) {
    echo json_encode([]);
}
?>