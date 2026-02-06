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
require_role(['ETUDIANT', 'ADMIN']);
require_once __DIR__ . '/../config/database.php';

$user = current_user();
$displayName = trim((($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')));
if ($displayName === '') {
  $displayName = $user['username'] ?? $user['email'] ?? 'Utilisateur';
}
$identifiant = $user['username'] ?? $user['email'] ?? 'N/A';
$roleDisplay = $user['role'] ?? 'ETUDIANT';
$matricule = $user['matricule'] ?? 'N/A';

// CLASSE & FILIÈRE 
$nom_classe = $user['nom_classe'] ?? null;
$id_classe  = $user['id_classe'] ?? null;
$id_filiere = null;

if ($id_classe) {
    $stmtC = $pdo->prepare("SELECT nom_classe, id_filiere FROM classe WHERE id_classe = ? LIMIT 1");
    $stmtC->execute([$id_classe]);
    $c = $stmtC->fetch(PDO::FETCH_ASSOC);
    if ($c) {
        $nom_classe = $c['nom_classe'];
        $id_filiere = $c['id_filiere'];
    }
}

// NOM DE LA FILIÈRE  
$nom_filiere = null;
if ($id_filiere) {
    $stmtF = $pdo->prepare("SELECT nom_filiere FROM filiere WHERE id_filiere = ? LIMIT 1");
    $stmtF->execute([$id_filiere]);
    $f = $stmtF->fetch(PDO::FETCH_ASSOC);
    if ($f) {
        $nom_filiere = $f['nom_filiere'];
    }
}

// RÉCUPÉRATION DES MATIÈRES DE LA FILIÈRE

$matieres = [];
if ($id_filiere) {
    $stmtM = $pdo->prepare("
        SELECT id_matiere, nom_matiere, coefficient
        FROM matiere
        WHERE filiere = ?
    ");
    $stmtM->execute([$id_filiere]);
    $matieres = $stmtM->fetchAll(PDO::FETCH_ASSOC);
}

// NOTES VALIDÉES
$notes_by_matiere = [];
if ($matricule) {
    $stmt = $pdo->prepare("
        SELECT n.*, m.nom_matiere, m.coefficient
        FROM note n
        LEFT JOIN matiere m ON n.id_matiere = m.id_matiere
        WHERE n.matricule = ? AND (n.type = 'DS' OR n.validated = 1)
        ORDER BY m.nom_matiere, n.type
    ");
    $stmt->execute([$matricule]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $mid = $r['id_matiere'] ?? 0;
        if (!isset($notes_by_matiere[$mid])) {
            $notes_by_matiere[$mid] = [
                'matiere' => $r['nom_matiere'] ?? 'N/A',
                'coefficient' => $r['coefficient'] ?? 1,
                'notes' => []
            ];
        }
        $notes_by_matiere[$mid]['notes'][] = $r;
    }
}

// CALCUL DES MOYENNES
$matiere_averages = [];
$total_weighted = 0;
$total_coeff = 0;

foreach ($notes_by_matiere as $mid => $data) {
    $coef = max(1, intval($data['coefficient'] ?? 1));
    $sum = 0;
    $count = 0;

    foreach ($data['notes'] as $n) {
        $sum += floatval($n['note']);
        $count++;
    }

    $avg = $count ? round($sum / $count, 2) : null;

    $matiere_averages[$mid] = [
        'matiere' => $data['matiere'],
        'avg' => $avg,
        'coef' => $coef,
        'notes' => $data['notes']
    ];

    if ($avg !== null) {
        $total_weighted += $avg * $coef;
        $total_coeff += $coef;
    }
}

$general_average = $total_coeff ? round($total_weighted / $total_coeff, 2) : null;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <?php include __DIR__ . '/header_links.php'; ?>
  <title>Tableau de Bord Étudiant - Mes Notes</title>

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
    .grades-table {
      background: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    .grades-table thead {
      background: #4338ca;
      color: white;
    }
    .grade-badge {
      padding: 6px 12px;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.9rem;
    }
    .grade-excellent { background: #dcfce7; color: #166534; }
    .grade-good { background: #dbeafe; color: #1e40af; }
    .grade-average { background: #fef3c7; color: #92400e; }
    .grade-poor { background: #fee2e2; color: #b91c1c; }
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
    .average-score {
      font-size: 2rem;
      font-weight: 700;
      color: #4338ca;
    }
    .subject-card {
      transition: transform 0.2s ease;
    }
    .subject-card:hover {
      transform: translateY(-2px);
    }

    @media (max-width: 992px) {
      .dashboard-container {
        flex-direction: column;
      }
      .sidebar {
        margin-bottom: 25px;
      }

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

      .average-score {
        font-size: 1.5rem;
      }

      .student-info {
        padding: 15px;
      }

      .table {
        font-size: 0.9rem;
      }

      .table th, .table td {
        padding: 0.5rem;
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
      }

      .student-info {
        padding: 12px;
        margin-bottom: 15px;
      }

      .student-info h4 {
        font-size: 1.1rem;
      }

      .student-info p {
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
      }

      .average-score {
        font-size: 1.3rem;
        margin-top: 10px;
      }

      .text-muted {
        font-size: 0.85rem;
      }

      .grades-table {
        border-radius: 10px;
        overflow: hidden;
      }

      .table {
        font-size: 0.85rem;
        margin-bottom: 0;
      }

      .table th {
        padding: 0.4rem 0.3rem;
        font-size: 0.8rem;
      }

      .table td {
        padding: 0.4rem 0.3rem;
      }

      .row {
        margin-right: 0;
        margin-left: 0;
      }

      .col-md-6 {
        padding-right: 0.25rem;
        padding-left: 0.25rem;
      }

      .col-lg-3 {
        order: 1;
        margin-bottom: 20px;
      }

      .col-lg-9 {
        order: 2;
      }
    }

    @media (max-width: 576px) {
      .dashboard-header {
        padding: 10px;
      }

      .dashboard-header h1 {
        font-size: 1.1rem;
      }

      .dashboard-header .fs-5 {
        font-size: 0.9rem !important;
      }

      .badge {
        font-size: 0.8rem;
        padding: 0.25rem 0.5rem;
      }

      .sidebar h5 {
        font-size: 0.95rem;
      }

      .nav-link {
        padding: 6px 10px;
        font-size: 0.85rem;
      }

      .student-info {
        padding: 10px;
      }

      .student-info h4 {
        font-size: 1rem;
      }

      .student-info p {
        font-size: 0.85rem;
      }

      .col-md-6 {
        min-width: 100%;
        flex: 0 0 100%;
        text-align: left;
      }

      .col-md-6.text-md-end {
        text-align: left !important;
        margin-top: 10px;
      }

      .average-score {
        font-size: 1.2rem;
      }

      .grades-table {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
      }

      .table {
        font-size: 0.8rem;
        min-width: 400px;
      }

      .table th, .table td {
        padding: 0.3rem 0.2rem;
      }

      .table th {
        font-size: 0.75rem;
      }

      .row.dashboard-container {
        flex-direction: column;
      }

      .col-lg-9 {
        min-width: 100%;
        flex: 0 0 100%;
        order: 2;
      }

      .col-lg-3 {
        min-width: 100%;
        flex: 0 0 100%;
        order: 1;
        margin-bottom: 20px;
      }
    }
  </style>
</head>

<body>

<div class="container">
  <!-- Header -->
  <div class="dashboard-header">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h1><i class="fas fa-chart-line me-3"></i>Tableau de Bord Étudiant</h1>
        <p class="mb-0 opacity-90">Suivi de vos résultats académiques</p>
      </div>
      <div class="text-end">
        <div class="fs-5">Bienvenue, <strong><?= htmlspecialchars($displayName) ?></strong></div>
        <div class="badge bg-light text-dark"><?= htmlspecialchars($roleDisplay) ?> • <?= htmlspecialchars($matricule) ?></div>
      </div>
    </div>
  </div>

  <div class="row dashboard-container">
    <!-- Sidebar -->
    <div class="col-lg-3">
      <div class="sidebar">
        <h5 class="mb-4 fw-bold"><i class="fas fa-user-graduate me-2"></i>Menu Étudiant</h5>
        <div class="nav flex-column">
          <a href="../views/student_interface.php" class="nav-link active"><i class="fas fa-chart-bar me-2"></i>Mes Notes</a>
          <a href="../views/EDT.php" class="nav-link"><i class="fas fa-calendar-alt me-2"></i>Emploi du Temps</a>
          <a href="../views/bulletin.php" class="nav-link"><i class="fas fa-file-lines me-2"></i>Mes Bulletins</a>
          <a href="../views/reclamation_justification.php" class="nav-link"><i class="fas fa-folder-open me-2"></i>Mes Réclamations</a>
          <hr class="my-3">
          <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a>
        </div>
      </div>
    </div>

    <!-- Main -->
    <div class="col-lg-9">
      <div class="student-info">
        <div class="row align-items-center">
          <div class="col-md-6">
            <h4><i class="fas fa-id-card me-2"></i>Informations Étudiant</h4>
            <p class="mb-1"><strong>Nom:</strong> <?= htmlspecialchars($displayName) ?></p>
            <p class="mb-1"><strong>Matricule :</strong> <?= htmlspecialchars($matricule) ?></p>
            <p class="mb-1"><strong>Filière:</strong> <?= htmlspecialchars($nom_filiere ?? 'N/A') ?> </p>
            <p class="mb-1"><strong>Niveau/Classe:</strong> <?= htmlspecialchars($nom_classe ?? 'N/A') ?></p>
          </div>
          <div class="col-md-6 text-md-end">
            <div class="average-score"><?= $general_average !== null ? $general_average . '/20' : 'N/A' ?></div>
            <div class="text-muted">Moyenne Générale (pondérée)</div>
          </div>
        </div>
      </div>

      <!-- Grades Table -->
      <div class="grades-table">
        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th scope="col">Matière</th>
                <th scope="col">Notes (type: valeur)</th>
                <th scope="col">Moyenne</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($matiere_averages)): foreach($matiere_averages as $mid => $m): ?>
                <tr class="subject-card">
                  <td><strong><?= htmlspecialchars($m['matiere']) ?></strong></td>
                  <td>
                    <?php foreach($m['notes'] as $n): ?>
                      <div><?= htmlspecialchars($n['type']) ?>: <?= htmlspecialchars($n['note']) ?> (<?= htmlspecialchars($n['created_at'] ?? '') ?>)</div>
                    <?php endforeach; ?>
                  </td>
                  <td><strong><?= $m['avg'] !== null ? $m['avg'] . ' (coef ' . $m['coef'] .')' : 'N/A' ?></strong></td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="3" class="text-center">Aucune note validée pour le moment.</td></tr>
              <?php endif; ?>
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
