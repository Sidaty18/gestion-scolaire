<?php
session_start();

// Timeout session
$timeout = 900; // 15 minutes
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $timeout)) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time();

// Auth & DB
require_once __DIR__ . '/../config/auth.php';
require_login(); // Vérifie si l'utilisateur est connecté
require_role(['ENSEIGNANT']); // Vérifie le rôle
$user = current_user(); // Récupère les infos utilisateur
require_once __DIR__ . '/../config/database.php'; // Connexion PDO

// ===== Gestion POST (classe/module/type) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['classe'], $_POST['module'], $_POST['type'])) { // Soumission du formulaire de filtre
    $_SESSION['selected_classe'] = $_POST['classe']; 
    $_SESSION['selected_module'] = $_POST['module']; 
    $_SESSION['selected_type'] = $_POST['type'];

    // Redirection pour éviter d’avoir POST dans l’URL
    header("Location: notes.php");
    exit();
}

// ===== Récupération depuis session =====
$classe = $_SESSION['selected_classe'] ?? '';
$module = $_SESSION['selected_module'] ?? '';
$type   = $_SESSION['selected_type'] ?? 'DS';

$students = [];
$id_classe = null;
$id_matiere = null;
$modules = [];

// Récupération des classes pour le select
$stmtClasses = $pdo->query('SELECT nom_classe FROM classe ORDER BY nom_classe ASC');
$classes = $stmtClasses->fetchAll(PDO::FETCH_COLUMN);

// Si classe choisie, récupérer son id, ses étudiants et ses modules
if ($classe !== '') {
    $stmt = $pdo->prepare('SELECT id_classe, id_filiere FROM classe WHERE nom_classe = ? LIMIT 1');
    $stmt->execute([$classe]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $id_classe = $row['id_classe'];
        $id_filiere = $row['id_filiere'];

        // Étudiants
        $stmtS = $pdo->prepare('SELECT matricule, prenom, nom FROM etudiant WHERE id_classe = ? ORDER BY nom, prenom');
        $stmtS->execute([$id_classe]);
        $students = $stmtS->fetchAll(PDO::FETCH_ASSOC);

        // Modules assignés à cette classe
        $stmtModules = $pdo->prepare("
            SELECT m.nom_matiere
            FROM matiere m
            INNER JOIN classe_matiere cm ON cm.id_matiere = m.id_matiere
            WHERE cm.id_classe = ?
            ORDER BY m.nom_matiere
        ");
        $stmtModules->execute([$id_classe]);
        $modules = $stmtModules->fetchAll(PDO::FETCH_COLUMN);

        // Récupérer id_matiere si module sélectionné
        if ($module !== '') {
            $stmtM = $pdo->prepare('SELECT id_matiere FROM matiere WHERE nom_matiere = ? AND filiere = ? LIMIT 1');
            $stmtM->execute([$module, $id_filiere]);
            $m = $stmtM->fetch(PDO::FETCH_ASSOC);
            $id_matiere = $m ? $m['id_matiere'] : null;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<?php include __DIR__ . '/header_links.php'; ?>
<title>Saisie des Notes</title>
<style>
/* === CSS inchangé === */
body { background: linear-gradient(135deg, #f0f9ff, #e6f3ff); min-height: 100vh; font-family: 'Segoe UI', sans-serif; padding: 20px; }
.card { border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
.card-header { background: #0f766e; color: white; border-radius: 12px 12px 0 0; }
.btn-success { background: #0f766e; border: none; }
.btn-success:hover { background: #115e59; }

@media (max-width: 992px) {
  .container {
    padding: 0;
  }

  .card {
    border-radius: 10px;
  }

  .card-body {
    padding: 15px;
  }

  .table {
    font-size: 0.9rem;
  }

  .table th, .table td {
    padding: 0.5rem;
  }

  .col-md-6, .col-md-4 {
    margin-bottom: 10px;
  }

  .form-select, .form-control {
    font-size: 0.95rem;
    padding: 0.5rem;
  }

  .btn {
    padding: 0.5rem 1rem;
    font-size: 0.95rem;
  }
}

@media (max-width: 768px) {
  body {
    padding: 10px;
  }

  .container {
    padding: 0;
  }

  h2 {
    font-size: 1.3rem;
  }

  .text-muted {
    font-size: 0.9rem;
  }

  .card {
    margin-bottom: 12px;
    border-radius: 10px;
  }

  .card-header {
    padding: 12px;
  }

  .card-header h5 {
    font-size: 1.05rem;
  }

  .card-body {
    padding: 12px;
  }

  .form-label {
    font-size: 0.95rem;
    margin-bottom: 3px;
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

  .table th, .table td {
    padding: 0.4rem 0.3rem;
  }

  .text-end {
    margin-top: 10px;
  }

  .row {
    margin-right: 0;
    margin-left: 0;
  }

  .col-md-6, .col-md-4 {
    padding-right: 0.25rem;
    padding-left: 0.25rem;
    min-width: 100%;
    flex: 0 0 100%;
  }

  .row.mb-3 {
    margin-bottom: 10px;
  }
}

@media (max-width: 576px) {
  body {
    padding: 5px;
  }

  .container {
    padding: 0;
  }

  h2 {
    font-size: 1.1rem;
    margin-bottom: 8px;
  }

  .mb-4 {
    margin-bottom: 12px;
  }

  .card {
    margin-bottom: 10px;
    border-radius: 8px;
  }

  .card-header {
    padding: 10px;
  }

  .card-header h5 {
    font-size: 0.95rem;
  }

  .card-body {
    padding: 10px;
  }

  .form-label {
    font-size: 0.9rem;
    margin-bottom: 2px;
  }

  .form-select, .form-control {
    font-size: 0.85rem;
    padding: 0.35rem 0.5rem;
  }

  .btn {
    padding: 0.35rem 0.6rem;
    font-size: 0.85rem;
  }

  .btn-outline-secondary {
    margin-left: 5px;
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

  .form-control[type="number"] {
    font-size: 0.8rem;
    padding: 0.25rem 0.3rem;
  }

  .form-check-input {
    width: 1rem;
    height: 1rem;
  }
}
</style>
</head>
<body>
<div class="container">

  <div class="mb-4">
    <h2><i class="fas fa-pen me-2"></i>Saisie des Notes</h2>
    <p class="text-muted">Enregistrer les notes des étudiants</p>
  </div>

  <!-- Choix Classe & Module -->
  <div class="card mb-4">
    <div class="card-header">
      <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Choix de la classe et du module</h5>
    </div>
    <div class="card-body">
      <form method="POST">
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Classe</label>
            <select class="form-select" name="classe" id="classe">
              <option value="">-- Choisir une classe --</option>
              <?php foreach($classes as $c): ?>
                <option value="<?= htmlspecialchars($c) ?>" <?= ($classe === $c) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($c) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6 mb-3">
            <label class="form-label">Module</label>
            <select class="form-select" name="module" id="module">
              <option value="">-- Choisir un module --</option>
              <?php foreach($modules as $m): ?>
                  <option value="<?= htmlspecialchars($m) ?>" <?= ($module === $m) ? 'selected' : '' ?>>
                      <?= htmlspecialchars($m) ?>
                  </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="row mb-3">
          <div class="col-md-4">
            <label class="form-label">Type de note</label>
            <select name="type" class="form-select" required>
                <option value="DS" <?= ($type=='DS') ? 'selected' : '' ?>>Devoir / CC</option>
                <option value="EXAM" <?= ($type=='EXAM') ? 'selected' : '' ?>>Examen</option>
            </select>
          </div>
        </div>

        <button class="btn btn-success"><i class="fas fa-search me-1"></i>Afficher les étudiants</button>
        <a href="teacher_interface.php" class="btn btn-outline-secondary ms-2"><i class="fas fa-arrow-left"></i> Retour</a>
      </form>
    </div>
  </div>

  <!-- Tableau des étudiants -->
  <div class="card">
    <div class="card-header">
      <h5 class="mb-0"><i class="fas fa-users me-2"></i>Liste des étudiants</h5>
    </div>
    <div class="card-body">
      <form method="post" action="save_notes.php">
        <input type="hidden" name="classe" value="<?= htmlspecialchars($classe) ?>">
        <input type="hidden" name="module" value="<?= htmlspecialchars($module) ?>">
        <input type="hidden" name="id_matiere" value="<?= htmlspecialchars($id_matiere) ?>">
        <input type="hidden" name="semestre" value="1">
        <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">

        <div class="table-responsive">
          <table class="table table-bordered align-middle">
            <thead class="table-success">
              <tr>
                <th>#</th>
                <th>Matricule</th>
                <th>Nom & Prénom</th>
                <th>Note /20</th>
                <th>Sélection</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($students) && $id_matiere): ?>
                  <?php $i = 1; foreach($students as $s): ?>
                  <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($s['matricule']) ?></td>
                    <td><?= htmlspecialchars($s['prenom'] . ' ' . $s['nom']) ?></td>
                    <td><input type="number" step="0.01" min="0" max="20" name="notes[<?= htmlspecialchars($s['matricule']) ?>]" class="form-control" /></td>
                    <td><input type="checkbox" name="selected_students[]" value="<?= htmlspecialchars($s['matricule']) ?>" checked></td>
                  </tr>
                  <?php endforeach; ?>
              <?php else: ?>
                  <tr><td colspan="5" class="text-center">Sélectionnez une classe et un module valides.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="text-end mt-3">
          <button type="submit" class="btn btn-success"><i class="fas fa-save me-1"></i>Enregistrer les notes</button>
        </div>
      </form>
    </div>
  </div>

</div>

<?php include __DIR__ . '/footer_links.php'; ?>

<script>
// Modules dynamiques via fetch (classe_matiere)
document.getElementById('classe').addEventListener('change', function() {
    const classe = this.value;
    const moduleSelect = document.getElementById('module');
    moduleSelect.innerHTML = '<option value="">-- Choisir un module --</option>';

    if (classe) {
        fetch('get_modules.php?classe=' + encodeURIComponent(classe))
            .then(res => res.json())
            .then(modules => {
                modules.forEach(m => {
                    const opt = document.createElement('option');
                    opt.value = m;
                    opt.textContent = m;
                    moduleSelect.appendChild(opt);
                });
            })
            .catch(err => console.error('Erreur chargement modules:', err));
    }
});
</script>
</body>
</html>
