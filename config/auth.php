<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Retourne l'utilisateur courant ou null
 */
function current_user() {
    return $_SESSION['user'] ?? null;
}

/**
 * Vérifie la connexion
 */
function require_login() {
    if (!isset($_SESSION['user'])) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Non authentifié']);
        } else {
            header('Location: index.php');
        }
        exit;
    }
}

/**
 * Vérifie les rôles
 */
function require_role($roles) {
    require_login();

    $userRole = $_SESSION['user']['role'] ?? null;

    if (!in_array($userRole, (array)$roles, true)) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Accès refusé']);
        } else {
            header('Location: message_refus.php');
        }
        exit;
    }
}
