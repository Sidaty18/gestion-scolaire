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
$id_enseignant = $user['id_enseignant'] ?? null;
$schedule = [];
if ($id_enseignant) {
    $stmt = $pdo->prepare("SELECT ed.*, m.nom_matiere, c.nom_classe
        FROM emploi_du_temps ed
        LEFT JOIN matiere m ON ed.id_matiere = m.id_matiere
        LEFT JOIN classe c ON ed.id_classe = c.id_classe
        WHERE ed.id_enseignant = ?
        ORDER BY FIELD(ed.jour,'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'), ed.debut");
    $stmt->execute([$id_enseignant]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) $schedule[$r['jour']][] = $r;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <?php include __DIR__ . '/header_links.php'; ?>
  <title>Emploi du Temps Enseignant</title>
  <style>
        body {
      background: linear-gradient(135deg, #f0fdfa 0%, #ccfbf1 100%);
      min-height: 100vh;
      font-family: 'Segoe UI', sans-serif;
      padding: 20px;
    }

    /* Header */
    .dashboard-header {
      background: linear-gradient(135deg, #0f766e 0%, #115e59 100%);
      color: white;
      border-radius: 15px;
      padding: 25px;
      margin-bottom: 30px;
      box-shadow: 0 4px 20px rgba(15,118,110,0.3);
    }

    /* Sidebar */
    .sidebar {
      background: white;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .nav-link {
      color: #0f766e !important;
      font-weight: 500;
      padding: 10px 15px;
      border-radius: 8px;
      margin-bottom: 8px;
    }

    .nav-link:hover,
    .nav-link.active {
      background: #0f766e;
      color: white !important;
    }

    /* Info card */
    .info-card {
      background: white;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 25px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    /* Schedule */
    .schedule-table {
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .schedule-table thead {
      background: #0f766e;
      color: white;
    }

    .time-slot {
      font-weight: 600;
      background: #f0fdfa;
      color: #0f766e;
      vertical-align: middle;
    }

    .schedule-cell {
      min-height: 90px;
      vertical-align: middle;
    }

    .course-card {
      background: #ecfeff;
      border-left: 5px solid #0f766e;
      border-radius: 8px;
      padding: 10px;
      margin-bottom: 6px;
      transition: transform 0.2s ease;
    }

    .course-card:hover {
      transform: translateY(-2px);
    }

    .course-title {
      font-weight: 700;
      color: #065f46;
      font-size: 0.95rem;
    }

    .course-info {
      font-size: 0.85rem;
      color: #444;
    }

    .empty-slot {
      background: #f9fafb;
    }

    @media (max-width: 992px) {
      .dashboard-header {
        padding: 15px;
      }

      .dashboard-header h1 {
        font-size: 1.5rem;
      }

      .dashboard-header .d-flex {
        flex-direction: column;
        gap: 15px;
      }

      .dashboard-header .text-end {
        text-align: start !important;
      }

      .sidebar {
        margin-bottom: 20px;
      }

      .info-card {
        padding: 15px;
      }

      .table {
        font-size: 0.9rem;
      }

      .table th, .table td {
        padding: 0.5rem;
      }

      .schedule-cell {
        min-height: 70px;
      }

      .course-card {
        padding: 8px;
        margin-bottom: 4px;
      }

      .course-title {
        font-size: 0.9rem;
      }

      .course-info {
        font-size: 0.8rem;
      }
    }

    @media (max-width: 768px) {
      body {
        padding: 10px;
      }

      .container {
        padding: 0;
      }

      .dashboard-header {
        padding: 12px;
        margin-bottom: 15px;
        border-radius: 12px;
      }

      .dashboard-header h1 {
        font-size: 1.3rem;
        margin-bottom: 10px;
      }

      .dashboard-header p {
        font-size: 0.9rem;
      }

      .nav-link {
        padding: 8px 12px;
        font-size: 0.95rem;
        margin-bottom: 5px;
      }

      .sidebar {
        padding: 12px;
        margin-bottom: 15px;
      }

      .sidebar h5 {
        font-size: 1rem;
        margin-bottom: 12px;
      }

      .info-card {
        padding: 12px;
        margin-bottom: 15px;
      }

      .info-card h4 {
        font-size: 1.1rem;
      }

      .info-card p {
        font-size: 0.9rem;
      }

      .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
      }

      .table {
        font-size: 0.85rem;
        min-width: 500px;
      }

      .table th {
        padding: 0.4rem 0.3rem;
        font-size: 0.8rem;
      }

      .table td {
        padding: 0.4rem 0.3rem;
      }

      .time-slot {
        font-weight: 600;
        font-size: 0.85rem;
      }

      .schedule-cell {
        min-height: 60px;
      }

      .course-card {
        padding: 6px;
        margin-bottom: 3px;
        font-size: 0.8rem;
      }

      .course-title {
        font-size: 0.85rem;
      }

      .course-info {
        font-size: 0.75rem;
      }

      .badge {
        font-size: 0.85rem;
        padding: 0.4rem 0.6rem;
      }

      .col-md-6 {
        min-width: 100%;
        flex: 0 0 100%;
        margin-bottom: 10px;
      }

      .text-md-end {
        text-align: start !important;
      }
    }

    @media (max-width: 576px) {
      body {
        padding: 5px;
      }

      .container {
        padding: 0;
      }

      .dashboard-header {
        padding: 10px;
      }

      .dashboard-header h1 {
        font-size: 1.1rem;
      }

      .dashboard-header .fs-5 {
        font-size: 0.9rem !important;
      }

      .dashboard-header .badge {
        font-size: 0.75rem;
        padding: 0.2rem 0.4rem;
      }

      .sidebar h5 {
        font-size: 0.95rem;
      }

      .nav-link {
        padding: 6px 10px;
        font-size: 0.85rem;
      }

      .info-card {
        padding: 10px;
      }

      .info-card h4 {
        font-size: 1rem;
      }

      .info-card p {
        font-size: 0.85rem;
      }

      .table {
        font-size: 0.75rem;
        min-width: 400px;
      }

      .table th, .table td {
        padding: 0.25rem 0.1rem;
      }

      .table th {
        font-size: 0.7rem;
      }

      .time-slot {
        font-size: 0.75rem;
        padding: 0.3rem 0.2rem;
      }

      .schedule-cell {
        min-height: 50px;
        padding: 0.2rem;
      }

      .course-card {
        padding: 4px;
        margin-bottom: 2px;
      }

      .course-title {
        font-size: 0.75rem;
        line-height: 1.2;
      }

      .course-info {
        font-size: 0.7rem;
        line-height: 1.2;
      }

      .row {
        flex-direction: column;
      }

      .col-lg-3, .col-lg-9 {
        min-width: 100%;
        flex: 0 0 100%;
        max-width: 100%;
      }

      .col-lg-3 {
        order: 2;
      }

      .col-lg-9 {
        order: 1;
      }
    }
  </style>
</head>
<body>

<div class="container">

  <!-- Header (inchangé) -->
  <div class="dashboard-header">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h1><i class="fas fa-calendar-alt me-3"></i>Mon Emploi du Temps</h1>
        <p class="mb-0 opacity-90">Planning hebdomadaire des cours</p>
      </div>
      <div class="text-end">
        <div class="fs-5">Bienvenue, <strong><?= htmlspecialchars(trim((($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?: ($user['username'] ?? $user['email'] ?? 'Utilisateur'))) ?></strong></div>
        <div class="badge bg-light text-dark"><?= htmlspecialchars($user['role'] ?? 'ENSEIGNANT') ?> • <?= htmlspecialchars($user['username'] ?? $user['email'] ?? 'N/A') ?></div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-lg-3">
      <div class="sidebar">
        <h5 class="fw-bold mb-4"><i class="fas fa-user-tie me-2"></i>Menu Enseignant</h5>
        <div class="nav flex-column">
          <a href="../views/teacher_interface.php" class="nav-link"><i class="fas fa-school me-2"></i>Mes Classes</a>
          <a href="../views/EDT_enseignant.php" class="nav-link active"><i class="fas fa-calendar-alt me-2"></i>Mon Emploi du Temps</a>
          <a href="../views/notes.php" class="nav-link"><i class="fas fa-pen me-2"></i>Saisie des Notes</a>
          <hr>
          <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a>
        </div>
      </div>
    </div>

    <div class="col-lg-9">
      <div class="info-card">
        <div class="row align-items-center">
          <div class="col-md-6">
            <h4><i class="fas fa-id-badge me-2"></i>Informations Enseignant</h4>
            <p class="mb-1"><strong>Nom :</strong> <?= htmlspecialchars(trim((($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?: ($user['username'] ?? $user['email'] ?? 'Utilisateur'))) ?></p>
            <p class="mb-0"><strong>Département :</strong> Informatique</p>
          </div>
          <div class="col-md-6 text-md-end">
            <span class="badge bg-success">Semaine</span>
          </div>
        </div>
      </div>

      <div class="schedule-table">
        <div class="table-responsive">
          <table class="table mb-0">
            <thead><tr><th>Heure</th><th>Lundi</th><th>Mardi</th><th>Mercredi</th><th>Jeudi</th><th>Vendredi</th></tr></thead>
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
                          <div class="course-card">
                            <div class="course-title"><?= htmlspecialchars($s['nom_matiere'] ?? '') ?></div>
                            <div class="course-info"><?= htmlspecialchars($s['nom_classe'] ?? '') ?><br><?= htmlspecialchars($s['salle'] ?? '') ?></div>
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