<?php
require_once __DIR__ . '/../config/auth.php';
require_login();
require_role(['ENSEIGNANT']);
require_once __DIR__ . '/../config/database.php';

$user = current_user();
$current_user_id = $user['id_user'] ?? null;

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Accès interdit.");
}

$classe = $_POST['classe'] ?? '';
$module = $_POST['module'] ?? '';
$id_matiere = $_POST['id_matiere'] ?? null;
$semestre = intval($_POST['semestre'] ?? 1);
$notes = $_POST['notes'] ?? [];
$type = $_POST['type'] ?? 'DS';
$commentaire_global = $_POST['commentaire'] ?? null;

if (empty($id_matiere) || empty($notes)) {
    die("<h1>Erreur : aucune note à enregistrer.</h1>");
}

try {
    $stmtFind = $pdo->prepare('SELECT id_note FROM note WHERE matricule = ? AND id_matiere = ? AND semestre = ? AND type = ? LIMIT 1');
    $stmtUpdate = $pdo->prepare('UPDATE note SET note = ?, created_by = ?, commentaire = ?, created_at = NOW(), validated = 0, validated_by = NULL, validated_at = NULL WHERE id_note = ?');
    $stmtInsert = $pdo->prepare('INSERT INTO note (matricule, id_matiere, semestre, note, type, created_by, commentaire, validated, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW())');

    foreach ($notes as $matricule => $value) {
        $noteRaw = trim($value);
        if ($noteRaw === '' || !is_numeric($noteRaw)) continue;
        $noteF = floatval($noteRaw);
        if ($noteF < 0 || $noteF > 20) continue;

        $stmtFind->execute([$matricule, $id_matiere, $semestre, $type]);
        $existing = $stmtFind->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $stmtUpdate->execute([$noteF, $current_user_id, $commentaire_global, $existing['id_note']]);
        } else {
            $stmtInsert->execute([$matricule, $id_matiere, $semestre, $noteF, $type, $current_user_id, $commentaire_global]);
        }
    }

    header("Location: notes.php?classe=" . urlencode($classe) . "&module=" . urlencode($module) . "&success=1");
    exit;
} catch (Exception $e) {
    die("Erreur serveur: " . htmlspecialchars($e->getMessage()));
}
?>