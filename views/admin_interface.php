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
require_role(['ADMIN']);
require_once __DIR__ . '/../config/database.php';
$user = current_user();

// CHANGEMENT: traitement ajout emploi du temps (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_edt'])) {
    $id_enseignant = $_POST['id_enseignant'] ?: null;
    $id_classe = $_POST['id_classe'] ?: null;
    $id_matiere = $_POST['id_matiere'] ?: null;
    $jour = $_POST['jour'] ?: 'Lundi';
    $debut = $_POST['debut'] ?: '08:00:00';
    $fin = $_POST['fin'] ?: '10:00:00';
    $salle = $_POST['salle'] ?: null;
    $created_by = $user['id_user'];

    $stmt = $pdo->prepare("INSERT INTO emploi_du_temps (id_enseignant, id_classe, id_matiere, jour, debut, fin, salle, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$id_enseignant, $id_classe, $id_matiere, $jour, $debut, $fin, $salle, $created_by]);
    header('Location: admin_interface.php?edt_ok=1');
    exit;
}

// CHANGEMENT: récupérer listes pour le formulaire (enseignants, classes, matieres)
$enseignants = $pdo->query("SELECT id_enseignant, prenom, nom FROM enseignant ORDER BY prenom")->fetchAll();
$classes = $pdo->query("SELECT id_classe, nom_classe FROM classe ORDER BY nom_classe")->fetchAll();
$matieres = $pdo->query("SELECT id_matiere, nom_matiere FROM matiere ORDER BY nom_matiere")->fetchAll();

// CHANGEMENT: Emplois du temps récents
$edt_recent = [];
try {
    $edt_recent = $pdo->query("SELECT ed.*, m.nom_matiere, c.nom_classe, CONCAT(te.prenom,' ',te.nom) AS ens_nom
        FROM emploi_du_temps ed
        LEFT JOIN matiere m ON ed.id_matiere = m.id_matiere
        LEFT JOIN classe c ON ed.id_classe = c.id_classe
        LEFT JOIN enseignant te ON ed.id_enseignant = te.id_enseignant
        ORDER BY ed.created_at DESC LIMIT 20")->fetchAll();
} catch (Exception $e) {
    // ignore if table missing
}

// CHANGEMENT: Récupérer dernières notes (pour tableau de bord admin), comme tu avais avant
$latestNotes = [];
try {
  $stmtNotes = $pdo->query("SELECT n.id_note, n.note, n.semestre, e.prenom AS etu_prenom, e.nom AS etu_nom, m.nom_matiere, n.matricule
    FROM note n
    LEFT JOIN etudiant e ON n.matricule = e.matricule
    LEFT JOIN matiere m ON n.id_matiere = m.id_matiere
    ORDER BY n.id_note DESC LIMIT 10");
  $latestNotes = $stmtNotes->fetchAll();
} catch (Exception $e) {
  // ignore
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <?php include __DIR__ . '/header_links.php'; ?>
  <title>Tableau de Bord Administrateur</title>
  <style>
    
    body {
      background: linear-gradient(135deg, #f8fbff 0%, #eef4ff 100%);
      min-height: 100vh;
      font-family: 'Segoe UI', sans-serif;
      padding: 20px;
    }

    .dashboard-header {
      background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
      color: white;
      border-radius: 15px;
      padding: 25px;
      margin-bottom: 30px;
      box-shadow: 0 4px 20px rgba(37, 99, 235, 0.3);
    }

    .sidebar {
      background: white;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .nav-link {
      color: #2563eb !important;
      font-weight: 500;
      padding: 10px 15px;
      border-radius: 8px;
      margin-bottom: 8px;
    }

    .nav-link:hover, .nav-link.active {
      background: #2563eb;
      color: white !important;
    }

    .nav-link.danger:hover {
      background: #dc2626;
      color: white !important;
    }

    .info-card {
      background: white;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 25px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .stat-box {
      border-left: 5px solid #2563eb;
      padding-left: 15px;
    }

    .stat-number {
      font-size: 2rem;
      font-weight: 700;
      color: #2563eb;
    }

    .table thead {
      background: #2563eb;
      color: white;
    }

    .badge-role {
      background: #fee2e2;
      color: #991b1b;
      font-weight: 600;
      padding: 5px 12px;
      border-radius: 20px;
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

      .container {
        padding: 10px;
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
    }

    @media (max-width: 768px) {
      body {
        padding: 10px;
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

      .info-card {
        padding: 12px;
        margin-bottom: 15px;
        border-radius: 10px;
      }

      .info-card h4 {
        font-size: 1.1rem;
        margin-bottom: 12px;
      }

      .form-select, .form-control {
        font-size: 0.9rem;
        padding: 0.4rem 0.6rem;
      }

      .btn {
        padding: 0.4rem 0.8rem;
        font-size: 0.9rem;
      }

      .table {
        font-size: 0.85rem;
      }

      .table th {
        padding: 0.4rem 0.3rem;
      }

      .table td {
        padding: 0.4rem 0.3rem;
      }

      .stat-number {
        font-size: 1.5rem;
      }

      .row {
        margin-right: 0;
        margin-left: 0;
      }

      .row > * {
        padding-right: 0.25rem;
        padding-left: 0.25rem;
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
        font-size: 0.9rem;
      }

      .info-card {
        padding: 10px;
      }

      .info-card h4 {
        font-size: 1rem;
      }

      .form-row {
        gap: 0.5rem;
      }

      .col-md-3, .col-md-4, .col-lg-3, .col-lg-9 {
        min-width: 100%;
        flex: 0 0 100%;
      }

      .form-select, .form-control, .form-label {
        font-size: 0.85rem;
      }

      .form-label {
        margin-bottom: 2px;
      }

      .table {
        font-size: 0.8rem;
      }

      .table th, .table td {
        padding: 0.3rem 0.2rem;
      }

      .stat-box {
        padding-left: 10px;
      }

      .stat-number {
        font-size: 1.3rem;
      }

      .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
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
        <h1><i class="fas fa-user-shield me-3"></i>Tableau de Bord Administrateur</h1>
        <p class="mb-0 opacity-90">Gestion complète du système académique</p>
      </div>
      <div class="text-end">
        <div class="fs-5">Bienvenue, <strong><?= htmlspecialchars(trim((($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?: ($user['username'] ?? $user['email'] ?? 'Utilisateur'))) ?></strong></div>
        <div class="badge bg-light text-dark"><?= htmlspecialchars($user['role'] ?? 'Administrateur') ?> • <?= htmlspecialchars($user['username'] ?? $user['email'] ?? 'N/A') ?></div>
      </div>
    </div>
  </div>

  <div class="row">

    <!-- Sidebar (conserver ta structure) -->
    <div class="col-lg-3">
      <div class="sidebar">
        <h5 class="fw-bold mb-4"><i class="fas fa-cogs me-2"></i>Menu Administrateur</h5>
        <div class="nav flex-column">
          <a href="admin_interface.php" class="nav-link active"><i class="fas fa-chart-pie me-2"></i>Tableau de Bord</a>
          <a href="gestion-etudiants.php" class="nav-link"><i class="fas fa-user-graduate me-2"></i>Gestion Étudiants</a>
          <a href="gestion-enseignants.php" class="nav-link"><i class="fas fa-chalkboard-teacher me-2"></i>Gestion Enseignants</a>
          <a href="classe-filiere.php" class="nav-link"><i class="fas fa-school me-2"></i>Classes & Filières</a>
          <a href="gestion-notes.php" class="nav-link"><i class="fas fa-clipboard-list me-2"></i>Gestion des Notes</a>
          <hr>
          <a href="logout.php" class="nav-link danger text-danger"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a>
        </div>
      </div>
    </div>

    <!-- Main -->
    <div class="col-lg-9">

      <!-- Formulaire ajout EDT (conserve structure) -->
      <div class="info-card">
        <h4>Ajouter un créneau à l'emploi du temps</h4>
        <form method="POST">
          <div class="row g-2">
            <div class="col-md-4">
              <label>Enseignant</label>
              <select class="form-select" name="id_enseignant">
                <option value="">-- Aucun (au choix) --</option>
                <?php foreach($enseignants as $ens): ?>
                  <option value="<?= htmlspecialchars($ens['id_enseignant']) ?>"><?= htmlspecialchars($ens['prenom'].' '.$ens['nom']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label>Classe</label>
              <select class="form-select" name="id_classe">
                <option value="">-- Aucun (au choix) --</option>
                <?php foreach($classes as $cl): ?>
                  <option value="<?= htmlspecialchars($cl['id_classe']) ?>"><?= htmlspecialchars($cl['nom_classe']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label>Matière</label>
              <select class="form-select" name="id_matiere" required>
                <?php foreach($matieres as $m): ?>
                  <option value="<?= intval($m['id_matiere']) ?>"><?= htmlspecialchars($m['nom_matiere']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-3">
              <label>Jour</label>
              <select class="form-select" name="jour">
                <option>Lundi</option><option>Mardi</option><option>Mercredi</option><option>Jeudi</option><option>Vendredi</option>
              </select>
            </div>
            <div class="col-md-3">
              <label>Début</label>
              <input type="time" name="debut" class="form-control" value="08:00">
            </div>
            <div class="col-md-3">
              <label>Fin</label>
              <input type="time" name="fin" class="form-control" value="10:00">
            </div>
            <div class="col-md-3">
              <label>Salle</label>
              <input type="text" name="salle" class="form-control" placeholder="Ex: 05-05">
            </div>
          </div>

          <button type="submit" name="add_edt" class="btn btn-primary mt-3">Ajouter</button>
        </form>
      </div>

      <!-- Emplois du temps récents (conserve ton tableau) -->
      <div class="info-card mt-3">
        <h4>Emplois du temps récents</h4>
        <div class="table-responsive">
          <table class="table mb-0">
            <thead><tr><th>Jour</th><th>Heure</th><th>Matière</th><th>Classe</th><th>Enseignant</th><th>Salle</th></tr></thead>
            <tbody>
              <?php if($edt_recent): foreach($edt_recent as $e): ?>
                <tr>
                  <td><?= htmlspecialchars($e['jour']) ?></td>
                  <td><?= htmlspecialchars(substr($e['debut'],0,5)) ?> - <?= htmlspecialchars(substr($e['fin'],0,5)) ?></td>
                  <td><?= htmlspecialchars($e['nom_matiere'] ?? '') ?></td>
                  <td><?= htmlspecialchars($e['nom_classe'] ?? '') ?></td>
                  <td><?= htmlspecialchars($e['ens_nom'] ?? '') ?></td>
                  <td><?= htmlspecialchars($e['salle'] ?? '') ?></td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="6">Aucun créneau</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Dernières notes (conserve ton bloc) -->
      <div class="info-card">
        <h4 class="mb-3"><i class="fas fa-sticky-note me-2"></i>Dernières notes saisies</h4>
        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th>Matricule</th>
                <th>Étudiant</th>
                <th>Matière</th>
                <th>Semestre</th>
                <th>Note</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($latestNotes)): ?>
                <?php foreach($latestNotes as $ln): ?>
                  <tr>
                    <td><?= htmlspecialchars($ln['matricule']) ?></td>
                    <td><?= htmlspecialchars(($ln['etu_prenom'] ?? '') . ' ' . ($ln['etu_nom'] ?? '')) ?></td>
                    <td><?= htmlspecialchars($ln['nom_matiere'] ?? '') ?></td>
                    <td><?= htmlspecialchars($ln['semestre']) ?></td>
                    <td><?= htmlspecialchars($ln['note']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="5" class="text-center">Aucune note enregistrée.</td></tr>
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