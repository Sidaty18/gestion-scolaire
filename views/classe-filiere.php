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
$error = '';
$success = '';

// === Ajout : déterminer le nom de la filière pour l'utilisateur courant ===
$filiere_display = '';
try {
    // Cas : l'utilisateur possède un id_filiere (entier FK)
    if (!empty($user['id_filiere'])) {
        $stmtF = $pdo->prepare('SELECT nom_filiere FROM filiere WHERE id_filiere = ? LIMIT 1');
        $stmtF->execute([(int)$user['id_filiere']]);
        $filiere_display = $stmtF->fetchColumn() ?: '';
    }
    // Cas : la relation filiere est déjà chargée dans $user (array ou object)
    elseif (!empty($user['filiere'])) {
        if (is_array($user['filiere'])) {
            $filiere_display = $user['filiere']['nom_filiere'] ?? '';
        } elseif (is_object($user['filiere'])) {
            $filiere_display = $user['filiere']->nom_filiere ?? '';
        } else {
            // autres cas (par ex. chaîne "filiere#1"), on garde la valeur brute
            $filiere_display = (string)$user['filiere'];
        }
    }
} catch (Exception $e) {
    // Ne pas casser l'affichage si erreur — on laisse $filiere_display vide
    $filiere_display = '';
}
// === Fin ajout ===

// Handle Add Classe
if (isset($_POST['add_classe'])) {
    $nom = trim($_POST['nom'] ?? '');
    $filiereName = trim($_POST['filiere'] ?? '');

    if ($nom === '' || $filiereName === '') {
        $error = 'Le nom de la classe et la filière sont requis.';
    } else {
        try {
            // Ensure filière exists (or create it)
            $stmt = $pdo->prepare('SELECT id_filiere FROM filiere WHERE nom_filiere = ? LIMIT 1');
            $stmt->execute([$filiereName]);
            $f = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($f) {
                $id_filiere = $f['id_filiere'];
            } else {
                $insF = $pdo->prepare('INSERT INTO filiere (nom_filiere) VALUES (?)');
                $insF->execute([$filiereName]);
                $id_filiere = $pdo->lastInsertId();
            }

            // Insert classe (etage/effectif left NULL, id_admin left NULL)
            $ins = $pdo->prepare('INSERT INTO classe (nom_classe, etage, effectif, id_filiere, id_admin) VALUES (?, NULL, NULL, ?, NULL)');
            $ins->execute([$nom, $id_filiere]);
            $success = 'Classe ajoutée avec succès.';
            header('Location: classe-filiere.php?ok=1');
            exit;
        } catch (Exception $e) {
            $error = 'Erreur lors de l\'ajout : ' . $e->getMessage();
        }
    }
}

// Handle Delete Classe
if (isset($_POST['delete_classe'])) {
    $id = intval($_POST['id_classe'] ?? 0);
    if ($id > 0) {
        try {
            $del = $pdo->prepare('DELETE FROM classe WHERE id_classe = ?');
            $del->execute([$id]);
            $success = 'Classe supprimée.';
            header('Location: classe-filiere.php?ok=1');
            exit;
        } catch (Exception $e) {
            $error = 'Impossible de supprimer la classe (contrainte FK?). ' . $e->getMessage();
        }
    } else {
        $error = 'Identifiant de classe invalide.';
    }
}

// Handle Edit Classe
if (isset($_POST['edit_classe'])) {
    $id = intval($_POST['id_classe'] ?? 0);
    $nom = trim($_POST['nom'] ?? '');
    $filiereName = trim($_POST['filiere'] ?? '');

    if ($id <= 0 || $nom === '' || $filiereName === '') {
        $error = 'Tous les champs sont requis pour la modification.';
    } else {
        try {
            // Ensure filière exists or create
            $stmt = $pdo->prepare('SELECT id_filiere FROM filiere WHERE nom_filiere = ? LIMIT 1');
            $stmt->execute([$filiereName]);
            $f = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($f) {
                $id_filiere = $f['id_filiere'];
            } else {
                $insF = $pdo->prepare('INSERT INTO filiere (nom_filiere) VALUES (?)');
                $insF->execute([$filiereName]);
                $id_filiere = $pdo->lastInsertId();
            }

            $upd = $pdo->prepare('UPDATE classe SET nom_classe = ?, id_filiere = ? WHERE id_classe = ?');
            $upd->execute([$nom, $id_filiere, $id]);
            $success = 'Classe modifiée.';
            header('Location: classe-filiere.php?ok=1');
            exit;
        } catch (Exception $e) {
            $error = 'Erreur lors de la modification : ' . $e->getMessage();
        }
    }
}

// Fetch classes from DB (replace session storage)
$classes = [];
try {
    $stmt = $pdo->query('SELECT c.id_classe, c.nom_classe, f.nom_filiere 
                         FROM classe c
                         LEFT JOIN filiere f ON c.id_filiere = f.id_filiere
                         ORDER BY c.nom_classe');
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = 'Erreur récupération classes: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8" />
<?php include __DIR__ . '/header_links.php'; ?>
<title>Gestion des Classes & Filières</title>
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
        <h1><i class="fas fa-school me-3"></i>Classes & Filières</h1>
        <p class="mb-0 opacity-90">Ajouter, modifier ou supprimer des classes et filières</p>
      </div>
      <div class="text-end">
        <div class="fs-5">Bienvenue, <strong><?= htmlspecialchars(trim((($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')) ?: ($user['username'] ?? $user['email'] ?? 'Utilisateur'))) ?></strong></div>
        <div class="badge bg-light text-dark">
          <?= htmlspecialchars($user['role'] ?? 'ADMIN') ?> • <?= htmlspecialchars($user['username'] ?? $user['email'] ?? 'N/A') ?>
          <?php if (!empty($filiere_display)): ?>
            <br><small>Filière: <?= htmlspecialchars($filiere_display) ?></small>
          <?php endif; ?>
        </div>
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
          <a href="gestion-etudiants.php" class="nav-link"><i class="fas fa-user-graduate me-2"></i>Gestion Étudiants</a>
          <a href="gestion-enseignants.php" class="nav-link"><i class="fas fa-chalkboard-teacher me-2"></i>Gestion Enseignants</a>
          <a href="classe-filiere.php" class="nav-link active"><i class="fas fa-school me-2"></i>Classes & Filières</a>
          <a href="gestion-notes.php" class="nav-link"><i class="fas fa-clipboard-list me-2"></i>Gestion des Notes</a>
          <hr>
          <a href="logout.php" class="nav-link danger text-danger"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="col-lg-9">

      <!-- Feedback messages -->
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php elseif (!empty($_GET['ok'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success ?: 'Opération effectuée avec succès.') ?></div>
      <?php endif; ?>

      <!-- Ajouter classe -->
      <div class="info-card mb-4">
        <h4>Ajouter une Classe</h4>
        <form method="POST">
          <div class="row g-2">
            <div class="col-md-6"><input class="form-control" name="nom" placeholder="Nom de la classe (ex: Licence 1 Informatique A)" required></div>
            <div class="col-md-6"><input class="form-control" name="filiere" placeholder="Filière (ex: Informatique)" required></div>
          </div>
          <button type="submit" name="add_classe" class="btn btn-primary mt-2"><i class="fas fa-plus me-2"></i>Ajouter</button>
        </form>
      </div>

      <!-- Table classes (loaded from DB) -->
      <div class="info-card">
        <h4>Liste des Classes</h4>
        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>ID</th>
                <th>Nom</th>
                <th>Filière</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($classes)): foreach($classes as $classe): ?>
                <tr>
                  <td><?= htmlspecialchars($classe['id_classe']) ?></td>
                  <td><?= htmlspecialchars($classe['nom_classe']) ?></td>
                  <td><?= htmlspecialchars($classe['nom_filiere'] ?? '') ?></td>
                  <td>
                    <!-- Modifier: bouton ouvre modal -->
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= intval($classe['id_classe']) ?>"><i class="fas fa-edit"></i></button>

                    <!-- Supprimer -->
                    <form method="POST" style="display:inline" onsubmit="return confirm('Confirmer la suppression de la classe ?');">
                      <input type="hidden" name="id_classe" value="<?= intval($classe['id_classe']) ?>">
                      <button type="submit" name="delete_classe" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                    </form>

                    <!-- Modal modifier -->
                    <div class="modal fade" id="editModal<?= intval($classe['id_classe']) ?>" tabindex="-1">
                      <div class="modal-dialog">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h5 class="modal-title">Modifier Classe</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                          </div>
                          <div class="modal-body">
                            <form method="POST">
                              <input type="hidden" name="id_classe" value="<?= intval($classe['id_classe']) ?>">
                              <div class="mb-2"><input class="form-control" name="nom" value="<?= htmlspecialchars($classe['nom_classe']) ?>" required></div>
                              <div class="mb-2"><input class="form-control" name="filiere" value="<?= htmlspecialchars($classe['nom_filiere'] ?? '') ?>" required></div>
                              <button type="submit" name="edit_classe" class="btn btn-primary">Enregistrer</button>
                            </form>
                          </div>
                        </div>
                      </div>
                    </div>

                  </td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="4" class="text-center">Aucune classe en base</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>