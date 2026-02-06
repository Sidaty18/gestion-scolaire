<?php

session_start();

$timeout = 900; // 15 minutes en secondes

if (isset($_SESSION['LAST_ACTIVITY']) &&
    (time() - $_SESSION['LAST_ACTIVITY'] > $timeout)) {

    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

$_SESSION['LAST_ACTIVITY'] = time();


require_once __DIR__ . '/../config/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';

$user = current_user();
$schedule = [];
$nom_filiere = 'N/A';
$nom_classe = null; // ✅ AJOUT
$id_classe = null;
$matricule = $user['matricule'] ?? null;

/* ===============================
   Récupération id_classe + nom_classe via matricule
================================ */
if ($matricule) {
    $stmtE = $pdo->prepare("
        SELECT e.id_classe, c.nom_classe
        FROM etudiant e
        JOIN classe c ON e.id_classe = c.id_classe
        WHERE e.matricule = ?
        LIMIT 1
    ");
    $stmtE->execute([$matricule]);
    $etudiant = $stmtE->fetch(PDO::FETCH_ASSOC);
    
    if ($etudiant) {
        $id_classe = $etudiant['id_classe'];
        $nom_classe = $etudiant['nom_classe']; // ✅ AJOUT
        
        // 🔹 Récupérer filière via la classe
        $stmtF = $pdo->prepare("
            SELECT f.nom_filiere
            FROM classe c
            JOIN filiere f ON c.id_filiere = f.id_filiere
            WHERE c.id_classe = ?
            LIMIT 1
        ");
        $stmtF->execute([$id_classe]);
        $f = $stmtF->fetch(PDO::FETCH_ASSOC);
        
        $nom_filiere = $f ? $f['nom_filiere'] : 'N/A';
    }
}

/* ===============================
   Charger emploi du temps
================================ */
if ($id_classe) {
    $stmt = $pdo->prepare("
        SELECT ed.*, 
               m.nom_matiere, 
               CONCAT(te.prenom,' ',te.nom) AS enseignant_nom
        FROM emploi_du_temps ed
        LEFT JOIN matiere m ON ed.id_matiere = m.id_matiere
        LEFT JOIN enseignant te ON ed.id_enseignant = te.id_enseignant
        WHERE ed.id_classe = ?
        ORDER BY 
            FIELD(ed.jour,'Lundi','Mardi','Mercredi','Jeudi','Vendredi'),
            ed.debut
    ");
    $stmt->execute([$id_classe]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $schedule[$r['jour']][] = $r;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <?php include __DIR__ . '/header_links.php'; ?>
  <title>Emploi du Temps - Tableau de Bord Étudiant</title>

  <!-- STYLE INCHANGÉ -->
  <style>
        body {
      background: linear-gradient(135deg, #f0f9ff 0%, #e6f3ff 100%);
      min-height: 100vh;
      font-family: 'Segoe UI', sans-serif;
      padding: 20px;
    }
    .dashboard-header {
      background: linear-gradient(135deg, #4338ca 0%, #5b21b6 100%);
      color: white;
      border-radius: 15px;
      padding: 25px;
      margin-bottom: 30px;
      box-shadow: 0 4px 20px rgba(67, 56, 202, 0.3);
    }
    .student-info {
      background: white;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 25px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    .schedule-table {
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      border : 2px solid black;
    }
    .schedule-table thead {
      background: #4338ca;
      color: white;
      border: 2px solid black;
    }
    .time-slot {
      font-weight: 600;
      background: #f0f9ff;
      color: #4338ca;
      padding: 12px 8px;
      vertical-align: middle;
      border: 2px solid black;
    }
    .schedule-cell {
      padding: 12px 8px;
      vertical-align: middle;
      min-height: 80px;
      position: relative;
      border: 2px solid black;
    }
    .subject-card {
      background: white;
      border: 2px solid #4338ca;
      border-radius: 8px;
      padding: 10px;
      margin-bottom: 8px;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .subject-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
    }
    .subject-title {
      font-weight: 700;
      color: #4338ca;
      font-size: 0.95rem;
      margin-bottom: 4px;
    }
    .subject-info {
      font-size: 0.85rem;
      color: #666;
    }
    .empty-slot {
      background: #f9fafb;
    }
    .sidebar {
      background: white;
      border-radius: 12px;
      padding: 20px;
      height: fit-content;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    .nav-link {
      color: #4338ca !important;
      font-weight: 500;
      padding: 10px 15px;
      border-radius: 8px;
      margin-bottom: 8px;
    }
    .nav-link:hover, .nav-link.active {
      background: #4338ca;
      color: white !important;
    }
    @media (max-width: 992px) {
      body { padding: 15px; }
      .container { padding: 10px; }
      .dashboard-header { padding: 20px; margin-bottom: 20px; }
      .dashboard-header h1 { font-size: 1.5rem; }
      .student-info { padding: 15px; }
      .student-info h4 { font-size: 1.1rem; }
      .sidebar { margin-bottom: 25px; padding: 15px; }
      .sidebar h5 { font-size: 1rem; }
      .nav-link { padding: 8px 10px; font-size: 0.9rem; }
      .schedule-table { font-size: 0.85rem; }
      .time-slot { padding: 10px 6px; font-size: 0.9rem; }
      .schedule-cell { padding: 10px 6px; min-height: 70px; }
      .subject-card { padding: 8px; }
      .subject-title { font-size: 0.9rem; }
      .subject-info { font-size: 0.8rem; }
      .badge { font-size: 0.85rem; }
    }
    @media (max-width: 768px) {
      body { padding: 10px; }
      .container { padding: 0; margin: 0 -10px; }
      .dashboard-header { padding: 15px; margin-bottom: 15px; border-radius: 10px; }
      .dashboard-header h1 { font-size: 1.3rem; }
      .dashboard-header p { font-size: 0.9rem; }
      .d-flex.justify-content-between { flex-direction: column; }
      .text-end { text-align: left !important; margin-top: 10px; }
      .dashboard-container { flex-direction: column; }
      .student-info { padding: 12px; margin-bottom: 15px; }
      .student-info h4 { font-size: 1rem; }
      .student-info p { font-size: 0.9rem; margin-bottom: 0.5rem; }
      .row { margin: 0; }
      .col-lg-3, .col-lg-9, .col-md-6 { padding: 5px; }
      .sidebar { padding: 15px; margin-bottom: 20px; height: auto; }
      .sidebar h5 { font-size: 1rem; }
      .nav-link { padding: 8px 10px; font-size: 0.9rem; }
      .schedule-table { border: 1px solid #4338ca; }
      .table-responsive { font-size: 0.85rem; overflow-x: auto; }
      .table { font-size: 0.8rem; margin-bottom: 0; }
      .table thead { font-size: 0.8rem; }
      .table td, .table th { padding: 0.5rem; }
      .time-slot { padding: 8px 4px; font-size: 0.8rem; }
      .schedule-cell { padding: 8px 4px; min-height: 60px; }
      .subject-card { padding: 8px; margin-bottom: 6px; }
      .subject-title { font-size: 0.85rem; }
      .subject-info { font-size: 0.75rem; }
      .badge { font-size: 0.75rem; }
    }
    @media (max-width: 576px) {
      body { padding: 8px; }
      .container { padding: 0; margin: 0 -8px; }
      .dashboard-header { padding: 12px; margin-bottom: 12px; border-radius: 8px; }
      .dashboard-header h1 { font-size: 1.1rem; }
      .dashboard-header p { font-size: 0.8rem; display: none; }
      .badge { font-size: 0.7rem; }
      .d-flex.justify-content-between { flex-direction: column; gap: 10px; }
      .text-end { text-align: left !important; }
      .dashboard-container { flex-direction: column; }
      .col-lg-3, .col-lg-9, .col-md-6 { width: 100% !important; padding: 0; margin-bottom: 10px; }
      .student-info { padding: 10px; margin-bottom: 12px; }
      .student-info h4 { font-size: 0.95rem; }
      .student-info p { font-size: 0.85rem; margin-bottom: 0.3rem; }
      .sidebar { padding: 12px; margin-bottom: 15px; }
      .sidebar h5 { font-size: 0.9rem; }
      .nav-link { padding: 6px 8px; font-size: 0.85rem; margin-bottom: 5px; }
      .schedule-table { border: 1px solid #4338ca; border-radius: 8px; }
      .table-responsive { display: block; overflow-x: auto; white-space: nowrap; }
      .table { font-size: 0.7rem; }
      .table thead { font-size: 0.65rem; }
      .table td, .table th { padding: 0.3rem 0.2rem; }
      .time-slot { padding: 6px 3px; font-size: 0.7rem; }
      .schedule-cell { padding: 6px 3px; min-height: 50px; }
      .subject-card { padding: 6px; margin-bottom: 4px; }
      .subject-title { font-size: 0.75rem; margin-bottom: 2px; }
      .subject-info { font-size: 0.65rem; }
    }
  </style>
</head>

<body>

<div class="container">
  <!-- Header -->
  <div class="dashboard-header">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h1><i class="fas fa-calendar-alt me-3"></i>Emploi du Temps</h1>
        <p class="mb-0 opacity-90">Planning hebdomadaire des cours</p>
      </div>
      <div class="text-end">
        <div class="fs-5">Bienvenue, <strong><?= htmlspecialchars(trim((($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?: ($user['username'] ?? $user['email'] ?? 'Utilisateur'))) ?></strong></div>
        <div class="badge bg-light text-dark"><?= htmlspecialchars($user['role'] ?? 'ETUDIANT') ?> • <?= htmlspecialchars($user['username'] ?? $user['email'] ?? 'N/A') ?></div>
      </div>
    </div>
  </div>

  <div class="row dashboard-container">
    <div class="col-lg-3">
      <div class="sidebar">
        <h5 class="mb-4 fw-bold"><i class="fas fa-user-graduate me-2"></i>Menu Étudiant</h5>
        <div class="nav flex-column">
          <a href="../views/student_interface.php" class="nav-link"><i class="fas fa-chart-bar me-2"></i>Mes Notes</a>
          <a href="../views/EDT.php" class="nav-link active"><i class="fas fa-calendar-alt me-2"></i>Emploi du Temps</a>
          <a href="../views/bulletin.php" class="nav-link"><i class="fas fa-file-lines me-2"></i>Mes Bulletins</a>
          <a href="../views/reclamation_justification.php" class="nav-link"><i class="fas fa-folder-open me-2"></i>Mes Réclamations</a>
          <hr class="my-3">
          <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a>
        </div>
      </div>
    </div>

    <div class="col-lg-9">
      <div class="student-info">
        <div class="row align-items-center">
          <div class="col-md-6">
            <h4><i class="fas fa-id-card me-2"></i>Informations Étudiant</h4>
            <p class="mb-1"><strong>Nom:</strong> <?= htmlspecialchars(trim((($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?: ($user['username'] ?? $user['email'] ?? 'Utilisateur'))) ?></p>
            <p class="mb-1"><strong>Matricule :</strong> <?= htmlspecialchars($user['matricule'] ?? 'N/A') ?></p>
            <p class="mb-1"><strong>Filière:</strong> <?= htmlspecialchars($nom_filiere) ?></p>
            <p class="mb-0"><strong>Niveau/Classe:</strong> <?= htmlspecialchars($nom_classe ?? 'N/A') ?></p>
          </div>
          <div class="col-md-6 text-md-end">
            <div class="badge bg-primary text-white">Semaine</div>
          </div>
        </div>
      </div>

      <!-- TABLE EMPLOI DU TEMPS -->
      <div class="schedule-table">
        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th scope="col">Heure</th>
                <th scope="col">Lundi</th>
                <th scope="col">Mardi</th>
                <th scope="col">Mercredi</th>
                <th scope="col">Jeudi</th>
                <th scope="col">Vendredi</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $times = [
                ['08:00:00','10:45:00'],
                ['11:30:00','13:00:00'],
                ['14:00:00','15:30:00'],
                ['15:45:00','17:15:00']
              ];
              $days = ['Lundi','Mardi','Mercredi','Jeudi','Vendredi'];
              foreach ($times as $t):
                $label = substr($t[0],0,5) . ' - ' . substr($t[1],0,5);
              ?>
              <tr>
                <td class="time-slot"><?= $label ?></td>
                <?php foreach ($days as $d): ?>
                  <td class="schedule-cell">
                    <?php if (!empty($schedule[$d])): ?>
                      <?php foreach($schedule[$d] as $s): ?>
                        <?php if ($s['debut'] <= $t[1] && $s['fin'] >= $t[0]): ?>
                          <div class="subject-card">
                            <div class="subject-title"><?= htmlspecialchars($s['nom_matiere'] ?? 'N/A') ?></div>
                            <div class="subject-info"><?= htmlspecialchars($s['enseignant_nom'] ?? '') ?><br><?= htmlspecialchars($s['salle'] ?? '') ?></div>
                          </div>
                        <?php endif; ?>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <div class="empty-slot"></div>
                    <?php endif; ?>
                  </td>
                <?php endforeach; ?>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>

<?php include __DIR__ . '/footer_links.php'; ?>
</body>
</html>
