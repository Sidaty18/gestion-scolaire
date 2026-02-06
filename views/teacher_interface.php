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
require_role(['ENSEIGNANT']);
require_once __DIR__ . '/../config/database.php';
$user = current_user();
$displayName = trim((($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')));
if ($displayName === '') {
  $displayName = $user['username'] ?? $user['email'] ?? 'Utilisateur';
}
$identifiant = $user['username'] ?? $user['email'] ?? 'N/A';
$roleDisplay = $user['role'] ?? 'ENSEIGNANT';
$matricule = $user['matricule'] ?? 'N/A';
$id_enseignant = $user['id_enseignant'] ?? 0;
$id_user = $user['id_user'] ?? null;

// CHANGEMENT: récupérer classes/modules enseignés depuis emploi_du_temps
$classesModules = [];
if ($id_enseignant) {
    $stmt = $pdo->prepare("SELECT DISTINCT c.nom_classe, m.nom_matiere
        FROM emploi_du_temps ed
        LEFT JOIN classe c ON ed.id_classe = c.id_classe
        LEFT JOIN matiere m ON ed.id_matiere = m.id_matiere
        WHERE ed.id_enseignant = ?");
    $stmt->execute([$id_enseignant]);
    $classesModules = $stmt->fetchAll();
}

// CHANGEMENT: récupérer dernières notes saisies par ce prof
$lastNotes = [];
if ($id_user) {
    $stmtN = $pdo->prepare("SELECT n.*, m.nom_matiere, e.prenom AS etu_prenom, e.nom AS etu_nom
        FROM note n
        LEFT JOIN matiere m ON n.id_matiere = m.id_matiere
        LEFT JOIN etudiant e ON n.matricule = e.matricule
        WHERE n.created_by = ?
        ORDER BY n.created_at DESC LIMIT 10");
    $stmtN->execute([$id_user]);
    $lastNotes = $stmtN->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <?php include __DIR__ . '/header_links.php'; ?>
  <title>Tableau de Bord Enseignant</title>
  <style>
      body {
      background: linear-gradient(135deg, #f0f9ff 0%, #e6f3ff 100%);
      min-height: 100vh;
      font-family: 'Segoe UI', sans-serif;
      padding: 20px;
    }
    .dashboard-header {
      background: linear-gradient(135deg, #0f766e 0%, #115e59 100%);
      color: white;
      border-radius: 15px;
      padding: 25px;
      margin-bottom: 30px;
      box-shadow: 0 4px 20px rgba(15, 118, 110, 0.3);
    }
    .info-card {
      background: white;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 25px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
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
    .nav-link:hover, .nav-link.active {
      background: #0f766e;
      color: white !important;
    }
    .table thead {
      background: #0f766e;
      color: white;
    }
    .badge-class {
      background: #ccfbf1;
      color: #065f46;
      font-weight: 600;
      border-radius: 20px;
      padding: 5px 12px;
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

      .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.85rem;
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

      .table {
        font-size: 0.85rem;
      }

      .table th {
        padding: 0.4rem 0.3rem;
        font-size: 0.8rem;
      }

      .table td {
        padding: 0.4rem 0.3rem;
      }

      .badge-class {
        font-size: 0.85rem;
        padding: 3px 8px;
      }

      .btn-sm {
        padding: 0.25rem 0.4rem;
        font-size: 0.8rem;
      }

      .row {
        margin-right: 0;
        margin-left: 0;
      }

      .col-md-6 {
        padding-right: 0.25rem;
        padding-left: 0.25rem;
      }

      .text-md-end {
        text-align: start !important;
        margin-top: 10px;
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

      .info-card {
        padding: 10px;
      }

      .info-card h4 {
        font-size: 1rem;
      }

      .info-card p {
        font-size: 0.85rem;
      }

      .col-md-6 {
        min-width: 100%;
        flex: 0 0 100%;
      }

      .text-md-end {
        text-align: start !important;
        margin-top: 10px;
      }

      .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
      }

      .table {
        font-size: 0.8rem;
        min-width: 350px;
      }

      .table th, .table td {
        padding: 0.3rem 0.2rem;
      }

      .table th {
        font-size: 0.75rem;
      }

      .btn-sm {
        padding: 0.2rem 0.3rem;
        font-size: 0.75rem;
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
        order: 1;
        margin-bottom: 20px;
      }

      .col-lg-9 {
        order: 2;
      }
    }
  </style>
</head>
<body>

<div class="container">

  <!-- Header (ta structure inchangée) -->
  <div class="dashboard-header">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h1><i class="fas fa-chalkboard-teacher me-3"></i>Tableau de Bord Enseignant</h1>
        <p class="mb-0 opacity-90">Gestion des classes et des cours</p>
      </div>
      <div class="text-end">
        <div class="fs-5">Bienvenue, <strong><?= htmlspecialchars($displayName) ?></strong></div>
        <div class="badge bg-light text-dark"><?= htmlspecialchars($roleDisplay) ?> • <?= htmlspecialchars($matricule) ?></div>
      </div>
    </div>
  </div>

  <div class="row">

    <!-- Sidebar (inchangé) -->
    <div class="col-lg-3">
      <div class="sidebar">
        <h5 class="fw-bold mb-4"><i class="fas fa-user-tie me-2"></i>Menu Enseignant</h5>
        <div class="nav flex-column">
          <a href="#" class="nav-link active"><i class="fas fa-school me-2"></i>Mes Classes</a>
          <a href="../views/teacher_EDT.php" class="nav-link"><i class="fas fa-calendar-alt me-2"></i>Mon Emploi du Temps</a>
          <a href="../views/notes.php" class="nav-link"><i class="fas fa-pen me-2"></i>Saisie des Notes</a>
          <hr>
          <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a>
        </div>
      </div>
    </div>

    <!-- Main Content (structure inchangée, données dynamiques injectées) -->
    <div class="col-lg-9">

      <div class="info-card">
        <div class="row">
          <div class="col-md-6">
            <h4><i class="fas fa-id-badge me-2"></i>Informations Enseignant</h4>
            <p><strong>Nom :</strong> <?= htmlspecialchars($displayName) ?></p>
            <p><strong>Identifiant :</strong> <?= htmlspecialchars($identifiant) ?></p>
            <p><strong>Département :</strong> Informatique</p>
          </div>
          <div class="col-md-6 text-md-end">
            <h2 class="text-success fw-bold"><?= count($classesModules) ?></h2>
            <div class="text-muted">Classes / Modules assignés</div>
          </div>
        </div>
      </div>

      <div class="info-card">
        <h4 class="mb-3"><i class="fas fa-users me-2"></i>Classes & Modules</h4>

        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th>Classe</th>
                <th>Module</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($classesModules)): ?>
                <?php foreach($classesModules as $cm): ?>
                  <tr>
                    <td><span class="badge-class"><?= htmlspecialchars($cm['nom_classe'] ?? 'N/A') ?></span></td>
                    <td><?= htmlspecialchars($cm['nom_matiere'] ?? '') ?></td>
                    <td>
                      <a href="notes.php?classe=<?= urlencode($cm['nom_classe'] ?? '') ?>&module=<?= urlencode($cm['nom_matiere'] ?? '') ?>" class="btn btn-sm btn-outline-success">
                        <i class="fas fa-pen"></i> Saisir
                      </a>
                      <a href="#" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> Voir</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="3">Aucune classe assignée</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="info-card">
        <h4 class="mb-3"><i class="fas fa-sticky-note me-2"></i>Dernières notes saisies</h4>
        <div class="table-responsive">
          <table class="table mb-0">
            <thead><tr><th>Étudiant</th><th>Matière</th><th>Note</th><th>Statut</th></tr></thead>
            <tbody>
              <?php if (!empty($lastNotes)): foreach($lastNotes as $ln): ?>
                <tr>
                  <td><?= htmlspecialchars(($ln['etu_prenom'] ?? '') . ' ' . ($ln['etu_nom'] ?? '')) ?></td>
                  <td><?= htmlspecialchars($ln['nom_matiere'] ?? '') ?></td>
                  <td><?= htmlspecialchars($ln['note']) ?></td>
                  <td><?= $ln['validated'] ? '<span class="badge bg-success">Validée</span>' : '<span class="badge bg-warning text-dark">En attente</span>' ?></td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="4">Aucune note saisie récemment.</td></tr>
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