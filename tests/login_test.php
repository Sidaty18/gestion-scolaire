<?php
require_once __DIR__ . '/../config/database.php';

function test_login($pdo, $role, $identifier, $password) {
    $roleUpper = strtoupper($role);
    if ($roleUpper === 'ADMIN') {
        $sql = "SELECT u.* FROM utilisateur u LEFT JOIN administrateur a ON u.id_user = a.id_user
                WHERE (u.username = ? OR a.email = ?) AND u.role = 'ADMIN' LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $sql = "SELECT * FROM utilisateur WHERE username = ? AND role = ? LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$identifier, $roleUpper]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$user) {
        echo "RESULT: no_user\n";
        return;
    }

    $storedPassword = $user['mot_de_passe'];
    $ok = false;
    if (password_verify($password, $storedPassword)) {
        $ok = true;
    } elseif (hash_equals($storedPassword, hash('sha256', $password))) {
        $ok = true;
    }

    if (!$ok) {
        echo "RESULT: wrong_password\n";
        return;
    }

    echo "RESULT: success | id_user={$user['id_user']} | role={$user['role']} | username={$user['username']}\n";
}

// --- Test cases ---
$cases = [
    ['role' => 'admin', 'identifier' => 'sidaty', 'password' => 'Le19juin2022@'],
    ['role' => 'admin', 'identifier' => 'sidaty@educonnect.com', 'password' => 'Le19juin2022@']
];

foreach ($cases as $c) {
    echo "Testing: role={$c['role']} identifier={$c['identifier']}\n";
    test_login($pdo, $c['role'], $c['identifier'], $c['password']);
    echo "---\n";
}

?>