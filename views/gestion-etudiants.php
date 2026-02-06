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
$user = current_user();
require_once __DIR__ . '/../config/database.php';

// Fonction unique pour générer le matricule
function genererMatricule(PDO $pdo, string $niveau): string
{
    if (stripos($niveau, '1') !== false) {
        $prefixNum = '1';
        $niveauLike = 'Licence 1';
    } elseif (stripos($niveau, '2') !== false) {
        $prefixNum = '2';
        $niveauLike = 'Licence 2';
    } else {
        $prefixNum = '3';
        $niveauLike = 'Licence 3';
    }

    $stmt = $pdo->prepare("
        SELECT matricule 
        FROM etudiant 
        WHERE niveau = ?
        ORDER BY matricule DESC 
        LIMIT 1
    ");
    $stmt->execute([$niveauLike]);
    $last = $stmt->fetchColumn();

    if ($last) {
        $numero = (int) substr($last, 3); // enlève ETU
        $nouveauNumero = $numero + 1;
    } else {
        $nouveauNumero = (int) ($prefixNum . '001');
    }

    return 'ETU' . $nouveauNumero;
}

// Récupérer toutes les classes pour le select
$stmtClasses = $pdo->query('SELECT id_classe, nom_classe FROM classe ORDER BY nom_classe ASC');
$classes = $stmtClasses->fetchAll(PDO::FETCH_ASSOC);

// Handle add student (store in DB)
if (isset($_POST['add_etudiant'])) {
    $prenom = trim($_POST['prenom'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $niveau = trim($_POST['niveau'] ?? '');
    $id_classe = trim($_POST['classe'] ?? '');

    if ($prenom === '' || $nom === '' || $niveau === '' || $id_classe === '') {
        $error = 'Tous les champs sont requis.';
    } else {
        // identifiant local format prenom.nom
        $local = preg_replace('/[^a-z0-9]/i', '.', strtolower($prenom . '.' . $nom));
        $email = $local . '@educonnect.sn';

        // Créer username unique
        $username = $local;
        $i = 1;
        $stmtCheck = $pdo->prepare('SELECT id_user FROM utilisateur WHERE username = ?');
        while (true) {
            $stmtCheck->execute([$username]);
            if (!$stmtCheck->fetch()) break;
            $username = $local . $i;
            $i++;
        }

        $defaultPwd = 'Etudiant@2025';
        $pwdHash = password_hash($defaultPwd, PASSWORD_DEFAULT);

        // Insert utilisateur
        $stmtIns = $pdo->prepare('INSERT INTO utilisateur (username, mot_de_passe, role) VALUES (?, ?, ?)');
        $stmtIns->execute([$username, $pwdHash, 'ETUDIANT']);
        $id_user = $pdo->lastInsertId();

        // Generate matricule
        $matricule = genererMatricule($pdo, $niveau);

        // Insert etudiant
        $stmtEtud = $pdo->prepare('INSERT INTO etudiant (matricule, prenom, nom, niveau, id_classe, id_user) VALUES (?, ?, ?, ?, ?, ?)');
        $stmtEtud->execute([$matricule, $prenom, $nom, $niveau, $id_classe, $id_user]);

        $success = 'Étudiant créé et enregistré en base. Mot de passe initial : ' . $defaultPwd;
    }
}

// Handle delete student
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id_user = $_GET['delete'];
    $stmtDelEtud = $pdo->prepare('DELETE FROM etudiant WHERE id_user = ?');
    $stmtDelEtud->execute([$id_user]);
    $stmtDelUser = $pdo->prepare('DELETE FROM utilisateur WHERE id_user = ?');
    $stmtDelUser->execute([$id_user]);
    header("Location: gestion-etudiants.php");
    exit();
}

// Fetch students
$students = [];
$stmt = $pdo->query('
    SELECT e.matricule, e.prenom, e.nom, c.nom_classe AS classe, u.username, u.id_user 
    FROM etudiant e 
    LEFT JOIN utilisateur u ON e.id_user = u.id_user 
    LEFT JOIN classe c ON e.id_classe = c.id_classe 
    ORDER BY e.matricule DESC
');
$students = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8" />
<?php include __DIR__ . '/header_links.php'; ?>
<title>Gestion des Étudiants</title>
<style>
body { background: linear-gradient(135deg, #f8fbff 0%, #eef4ff 100%); font-family: 'Segoe UI', sans-serif; padding: 20px; }
.dashboard-header { background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%); color: white; border-radius: 15px; padding: 25px; margin-bottom: 30px; box-shadow: 0 4px 20px rgba(37, 99, 235, 0.3);}
.sidebar { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);}
.nav-link { color: #2563eb !important; font-weight: 500; padding: 10px 15px; border-radius: 8px; margin-bottom: 8px;}
.nav-link:hover, .nav-link.active { background: #2563eb; color: white !important;}
.info-card { background: white; border-radius: 12px; padding: 20px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);}
.table thead { background: #2563eb; color: white;}
.btn-primary { background: #2563eb; border: none;}
.btn-primary:hover { background: #1e40af;}
.btn-danger { background: #dc3545; border: none;}
.btn-danger:hover { background: #b02a37;}

  @media (max-width: 992px) {
    body { padding: 15px; }
    .container { padding: 10px; }
    .dashboard-header { padding: 20px; margin-bottom: 20px; }
    .dashboard-header h1 { font-size: 1.5rem; }
    .sidebar { margin-bottom: 25px; }
    .info-card { padding: 15px; margin-bottom: 20px; }
    .info-card h4 { font-size: 1.1rem; }
    .table { font-size: 0.9rem; }
    .btn { font-size: 0.9rem; padding: 0.4rem 0.8rem; }
  }

  @media (max-width: 768px) {
    body { padding: 10px; }
    .container { padding: 0; margin: 0 -10px; }
    .dashboard-header { padding: 15px; margin-bottom: 15px; border-radius: 10px; }
    .dashboard-header h1 { font-size: 1.3rem; }
    .dashboard-header p { font-size: 0.9rem; }
    .d-flex.justify-content-between { flex-direction: column; }
    .text-end { text-align: left !important; margin-top: 10px; }
    .row { margin: 0; }
    .col-lg-3, .col-lg-9, .col-md-6 { padding: 5px; }
    .sidebar { padding: 15px; margin-bottom: 20px; }
    .sidebar h5 { font-size: 1rem; }
    .nav-link { padding: 8px 10px; font-size: 0.9rem; }
    .info-card { padding: 12px; margin-bottom: 15px; border-radius: 10px; }
    .info-card h4 { font-size: 1rem; }
    .info-card form .row { gap: 0.5rem !important; }
    .form-control { font-size: 0.9rem; padding: 0.5rem; }
    .table-responsive { font-size: 0.85rem; overflow-x: auto; }
    .table { font-size: 0.8rem; margin-bottom: 0; }
    .table thead { font-size: 0.8rem; }
    .table td, .table th { padding: 0.5rem; }
    .btn { font-size: 0.8rem; padding: 0.35rem 0.6rem; }
    .modal-dialog { margin: 10px auto; }
    .modal-content { border-radius: 8px; }
  }

  @media (max-width: 576px) {
    body { padding: 8px; }
    .container { padding: 0; margin: 0 -8px; }
    .dashboard-header { padding: 12px; margin-bottom: 12px; border-radius: 8px; }
    .dashboard-header h1 { font-size: 1.1rem; }
    .dashboard-header p { font-size: 0.8rem; display: none; }
    .badge { font-size: 0.75rem; }
    .d-flex.justify-content-between { flex-direction: column; gap: 10px; }
    .text-end { text-align: left !important; }
    .col-lg-3, .col-lg-9, .col-md-3, .col-md-6 { width: 100% !important; padding: 0; margin-bottom: 10px; }
    .sidebar { padding: 12px; margin-bottom: 15px; }
    .sidebar h5 { font-size: 0.9rem; }
    .nav-link { padding: 6px 8px; font-size: 0.85rem; margin-bottom: 5px; }
    .info-card { padding: 10px; margin-bottom: 12px; }
    .info-card h4 { font-size: 0.95rem; margin-bottom: 10px; }
    .info-card form .row { gap: 0.3rem !important; flex-wrap: wrap; }
    .form-control { font-size: 0.85rem; padding: 0.4rem 0.5rem; width: 100%; }
    .table-responsive { display: block; overflow-x: auto; white-space: nowrap; }
    .table { font-size: 0.75rem; }
    .table thead { font-size: 0.7rem; }
    .table td, .table th { padding: 0.35rem 0.25rem; }
    .btn { font-size: 0.7rem; padding: 0.3rem 0.5rem; }
    .btn i { margin-right: 0 !important; }
    .alert { padding: 0.75rem; font-size: 0.85rem; margin-bottom: 10px; }
  }
</style>
</head>
<body>

<div class="container">

  <!-- Header -->
  <div class="dashboard-header">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h1><i class="fas fa-user-graduate me-3"></i>Gestion des Étudiants</h1>
        <p class="mb-0 opacity-90">Ajouter, modifier ou supprimer les étudiants</p>
      </div>
      <div class="text-end">
        <div class="fs-5">Bienvenue, <strong><?= htmlspecialchars(trim((($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?: ($user['username'] ?? $user['email'] ?? 'Utilisateur'))) ?></strong></div>
        <div class="badge bg-light text-dark"><?= htmlspecialchars($user['role'] ?? 'ADMIN') ?> • <?= htmlspecialchars($user['username'] ?? $user['email'] ?? 'N/A') ?></div>
      </div>
    </div>
  </div>

  <div class="row">

    <!-- Sidebar -->
    <div class="col-lg-3">
      <div class="sidebar">
        <h5 class="fw-bold mb-4"><i class="fas fa-cogs me-2"></i>Menu Administrateur</h5>
        <div class="nav flex-column">
          <a href="admin_interface.php" class="nav-link"><i class="fas fa-chart-pie me-2"></i>Tableau de Bord</a>
          <a href="gestion-etudiants.php" class="nav-link active"><i class="fas fa-user-graduate me-2"></i>Gestion Étudiants</a>
          <a href="gestion-enseignants.php" class="nav-link"><i class="fas fa-chalkboard-teacher me-2"></i>Gestion Enseignants</a>
          <a href="classe-filiere.php" class="nav-link"><i class="fas fa-school me-2"></i>Classes & Filières</a>
          <a href="gestion-notes.php" class="nav-link"><i class="fas fa-clipboard-list me-2"></i>Gestion des Notes</a>
          <hr>
          <a href="logout.php" class="nav-link danger text-danger"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="col-lg-9">

      <!-- Ajouter étudiant -->
      <div class="info-card mb-4">
        <h4>Ajouter un étudiant</h4>
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif (!empty($success)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <form method="POST">
          <div class="row g-2">
            <div class="col-md-3"><input class="form-control" name="prenom" placeholder="Prénom" required></div>
            <div class="col-md-3"><input class="form-control" name="nom" placeholder="Nom" required></div>
            <div class="col-md-3">
              <select class="form-control" name="niveau" id="niveau" required onchange="updatePreview()">
                <option value="">-- Niveau --</option>
                <option value="Licence 1">Licence 1</option>
                <option value="Licence 2">Licence 2</option>
                <option value="Licence 3">Licence 3</option>
              </select>
           </div>
           <div class="col-md-3">
              <select class="form-control" name="classe" required>
                  <option value="">-- Classe --</option>
                  <?php foreach($classes as $cl): ?>
                      <option value="<?= $cl['id_classe'] ?>"><?= htmlspecialchars($cl['nom_classe']) ?></option>
                  <?php endforeach; ?>
              </select>
           </div>
          </div>
          <button type="submit" name="add_etudiant" class="btn btn-primary mt-2"><i class="fas fa-plus me-2"></i>Ajouter</button>
        </form>
      </div>

      <div class="mt-2">
        <strong>Matricule prévisionnel :</strong>
        <span id="matriculePreview" class="badge bg-info text-dark">—</span>
      </div>

      <!-- Table étudiants -->
      <div class="info-card">
        <h4>Liste des Étudiants</h4>
        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>Matricule</th>
                <th>Prénom</th>
                <th>Nom</th>
                <th>Classe</th>
                <th>Email</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($students)): ?>
                <?php foreach($students as $etudiant): ?>
                  <tr>
                    <td><?= htmlspecialchars($etudiant['matricule']) ?></td>
                    <td><?= htmlspecialchars($etudiant['prenom']) ?></td>
                    <td><?= htmlspecialchars($etudiant['nom']) ?></td>
                    <td><?= htmlspecialchars($etudiant['classe']) ?></td>
                    <td><?= htmlspecialchars($etudiant['username'] ?? '') ?>@educonnect.sn</td>
                    <td>
                        <a href="?delete=<?= $etudiant['id_user'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer cet étudiant ?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="6" class="text-center">Aucun étudiant</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>
<script>
function updatePreview() {
  const niveau = document.getElementById('niveau').value;
  const preview = document.getElementById('matriculePreview');

  if (!niveau) {
    preview.textContent = '—';
    return;
  }

  fetch('preview_matricule.php?niveau=' + encodeURIComponent(niveau))
    .then(res => res.text())
    .then(data => preview.textContent = data)
    .catch(() => preview.textContent = 'Erreur');
}
</script>

</body>
</html>
