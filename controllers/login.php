<?php
session_start();
require_once (__DIR__ . '/../config/database.php'); 

// Récupère et valide les champs
$role = $_POST['role'] ?? '';
$identifier = trim($_POST['email'] ?? ''); // peut être username ou email selon le cas
$password = $_POST['password'] ?? '';

if (!$role || !$identifier || !$password) {
    header('Location: ../views/index.php?error=' . urlencode('Veuillez remplir tous les champs obligatoires.'));
    exit;
}

try {
    // Map role from form (english) to DB role values (french)
    $roleMap = [
        'student' => 'ETUDIANT',
        'teacher' => 'ENSEIGNANT',
        'admin'   => 'ADMIN'
    ];
    $roleUpper = $roleMap[strtolower($role)] ?? strtoupper($role);

    if ($roleUpper === 'ADMIN') {
        // L'email de l'admin est stocké dans la table administrateur, tandis que
        // les comptes sont dans utilisateur (username, mot_de_passe, role).
        // On cherche soit par username, soit par administrateur.email.
        $sql = "SELECT u.* FROM utilisateur u LEFT JOIN administrateur a ON u.id_user = a.id_user
                WHERE (u.username = ? OR a.email = ?) AND u.role = 'ADMIN' LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
    // ===== ENSEIGNANT =====
    if ($roleUpper === 'ENSEIGNANT') {

        $sql = "SELECT u.*
                FROM utilisateur u
                INNER JOIN enseignant e ON e.id_user = u.id_user
                WHERE (u.username = ? OR e.email = ?)
                  AND u.role = 'ENSEIGNANT'
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

    } else {
        // ===== ETUDIANT =====
        // ===== ETUDIANT =====
$sql = "SELECT u.*
        FROM utilisateur u
        INNER JOIN etudiant s ON s.id_user = u.id_user
        WHERE (
            u.username = ?
            OR CONCAT(u.username, '@educonnect.sn') = ?
        )
        AND u.role = 'ETUDIANT'
        LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

    }
}


    if (!$user) {
        header('Location: ../views/index.php?error=' . urlencode('Identifiants invalides.'));
        exit;
    }

    $storedPassword = $user['mot_de_passe'];
    $ok = false;
    // Supporter les deux cas : mot de passe haché avec password_hash(),
    // ou haché avec SHA2 en base (hex) comme dans le script SQL initial.
    if (password_verify($password, $storedPassword)) {
        $ok = true;
    } elseif (hash_equals($storedPassword, hash('sha256', $password))) {
        $ok = true;
    }

    if (!$ok) {
        header('Location: ../views/index.php?error=' . urlencode('Mot de passe incorrect.'));
        exit;
    }

    // Connexion réussie : récupérer infos spécifiques selon le rôle
    $sessionUser = [
        'id_user' => $user['id_user'],
        'username' => $user['username'],
        'role' => $user['role']
    ];

    if ($user['role'] === 'ADMIN') {
        $stmtAdmin = $pdo->prepare("SELECT * FROM administrateur WHERE id_user = ? LIMIT 1");
        $stmtAdmin->execute([$user['id_user']]);
        $adminData = $stmtAdmin->fetch(PDO::FETCH_ASSOC);
        // si l'enregistrement administrateur n'existe pas, on garde des valeurs par défaut
        if ($adminData) {
            $sessionUser['nom'] = $adminData['nom'] ?? '';
            $sessionUser['prenom'] = $adminData['prenom'] ?? '';
            $sessionUser['email'] = $adminData['email'] ?? $user['username'];
        } else {
            $sessionUser['nom'] = $user['username'];
            $sessionUser['prenom'] = '';
            $sessionUser['email'] = $user['username'];
        }
        $_SESSION['user'] = $sessionUser;
        header('Location: ../views/admin_interface.php');
        exit;

    } elseif ($user['role'] === 'ENSEIGNANT') {
        // D'abord tenter par id_user (lien normal)
        $stmtTeacher = $pdo->prepare("SELECT * FROM enseignant WHERE id_user = ? LIMIT 1");
        $stmtTeacher->execute([$user['id_user']]);
        $teacherData = $stmtTeacher->fetch(PDO::FETCH_ASSOC);

        // Si pas trouvé via id_user, essayer de trouver via l'email fourni (cas où id_user n'est pas lié)
        if (!$teacherData) {
            $stmtTeacher = $pdo->prepare("SELECT * FROM enseignant WHERE email = ? LIMIT 1");
            $stmtTeacher->execute([$identifier]);
            $teacherData = $stmtTeacher->fetch(PDO::FETCH_ASSOC);
        }

        // Remplir la session avec des valeurs sûres même si la table enseignant est partiellement incohérente
        if ($teacherData) {
            $sessionUser['nom'] = $teacherData['nom'] ?? ($user['username'] ?? '');
            $sessionUser['prenom'] = $teacherData['prenom'] ?? '';
            $sessionUser['id_enseignant'] = $teacherData['id_enseignant'] ?? null;
            $sessionUser['matricule'] = $teacherData['id_enseignant'] ?? null; // si besoin ailleurs
        } else {
            // Fallback : utiliser username comme nom si aucune info enseignant trouvée
            $sessionUser['nom'] = $user['username'];
            $sessionUser['prenom'] = '';
            $sessionUser['id_enseignant'] = null;
        }

        $_SESSION['user'] = $sessionUser;
        header('Location: ../views/teacher_interface.php');
        exit;

    } else {
        // ETUDIANT
        $stmtStudent = $pdo->prepare("SELECT * FROM etudiant WHERE id_user = ? LIMIT 1");
        $stmtStudent->execute([$user['id_user']]);
        $studentData = $stmtStudent->fetch(PDO::FETCH_ASSOC);

        if (!$studentData) {
            // essayer via email si id_user non lié
            $stmtStudent = $pdo->prepare("SELECT * FROM etudiant WHERE email = ? LIMIT 1");
            $stmtStudent->execute([$identifier]);
            $studentData = $stmtStudent->fetch(PDO::FETCH_ASSOC);
        }

        if ($studentData) {
            $sessionUser['nom'] = $studentData['nom'] ?? ($user['username'] ?? '');
            $sessionUser['prenom'] = $studentData['prenom'] ?? '';
            $sessionUser['matricule'] = $studentData['matricule'] ?? null;
            $sessionUser['id_classe'] = $studentData['id_classe'] ?? null;
        } else {
            // Fallback
            $sessionUser['nom'] = $user['username'];
            $sessionUser['prenom'] = '';
        }

        $_SESSION['user'] = $sessionUser;
        header('Location: ../views/student_interface.php');
        exit;
    }

} catch (Exception $e) {
    // Ne pas exposer le message d'erreur en production ; ici on redirige avec message générique
    header('Location: ../views/index.php?error=' . urlencode('Erreur serveur : ' . $e->getMessage()));
    exit;
}
?>