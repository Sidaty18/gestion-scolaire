<?php
header('Content-Type: application/json; charset=utf-8');
if (ob_get_length()) ob_clean();
ini_set('display_errors', 0);
error_reporting(0);

session_start();
// validate_note.php - Always return JSON for AJAX calls, avoid HTML redirects
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

// get current user in a safe way
$admin = null;
try {
    // current_user() comes from auth; but require_role would redirect (HTML). So call current_user and check role manually.
    $admin = function_exists('current_user') ? current_user() : null;
} catch (Exception $e) {
    $admin = null;
}

// Helper to send JSON and exit
function json_exit($arr) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($arr);
    exit;
}

// If request not POST, return JSON error
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_exit(['success' => false, 'message' => 'Méthode non autorisée']);
}

// Check role manually and return JSON error instead of redirecting
$userRole = $admin['role'] ?? null;
if (!$admin || $userRole !== 'ADMIN') {
    json_exit(['success' => false, 'message' => 'Accès refusé — authentification requise ou droits insuffisants.']);
}

$id_note = intval($_POST['id_note'] ?? 0);
$action = $_POST['action'] ?? '';
$admin_id = $admin['id_user'] ?? null;

if (!$id_note || !in_array($action, ['validate','reject'], true)) {
    json_exit(['success' => false, 'message' => 'Paramètres manquants ou invalides.']);
}

try {
    $validated = ($action === 'validate') ? 1 : -1;

    $stmt = $pdo->prepare("
        UPDATE note 
        SET validated = ?, validated_by = ?, validated_at = NOW()
        WHERE id_note = ?
    ");
    $stmt->execute([$validated, $admin_id, $id_note]);

    json_exit([
        'success' => true,
        'validated' => $validated
    ]);
} catch (Exception $e) {
    json_exit([
        'success' => false,
        'message' => 'Erreur serveur : ' . $e->getMessage()
    ]);
}
