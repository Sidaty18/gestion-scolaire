<?php
$host = "localhost";
$db = "Gestion_Academique";
$user = "root";
$pass = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

$matricule = $_GET['matricule'];
$semestre = $_GET['semestre'];

// Récupérer les notes avec matières et appréciations
$stmt = $pdo->prepare("
    SELECT m.nom_matiere, n.note,
        CASE 
            WHEN n.note >= 16 THEN 'Excellent'
            WHEN n.note >= 14 THEN 'Très Bien'
            WHEN n.note >= 12 THEN 'Bien'
            WHEN n.note >= 10 THEN 'Assez Bien'
            ELSE 'Insuffisant'
        END AS appreciation
    FROM note n
    JOIN matiere m ON n.id_matiere = m.id_matiere
    JOIN etudiant e ON n.matricule = e.matricule
    JOIN classe c ON e.id_classe = c.id_classe
    WHERE n.matricule = ? AND n.semestre = ?
    ORDER BY m.nom_matiere ASC
");
$stmt->execute([$matricule, $semestre]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($notes);
?>
