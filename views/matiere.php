<?php name=assign_matiere.php
// assign_matiere.php
require_once __DIR__ . '/../config/auth.php';
require_role(['ADMIN']);
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: gestion-notes.php');
    exit;
}

$id_note = intval($_POST['id_note'] ?? 0);
$id_matiere = intval($_POST['id_matiere'] ?? 0);

if ($id_note <= 0 || $id_matiere <= 0) {
    header('Location: gestion-notes.php?error=' . urlencode('Paramètres invalides'));
    exit;
}

try {
    $stmt = $pdo->prepare('UPDATE note SET id_matiere = ? WHERE id_note = ?');
    $stmt->execute([$id_matiere, $id_note]);
    header('Location: gestion-notes.php?ok=1');
    exit;
} catch (Exception $e) {
    header('Location: gestion-notes.php?error=' . urlencode('Erreur: ' . $e->getMessage()));
    exit;
}
?>