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
require_once __DIR__ . '/../config/database.php';

require_once __DIR__ . '/../config/auth.php';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8" />
<?php include __DIR__ . '/header_links.php'; ?>
<title>Gestion des Enseignants</title>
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
        <h1><i class="fas fa-chalkboard-teacher me-3"></i>Gestion des Enseignants</h1>
        <p class="mb-0 opacity-90">Ajouter, modifier ou supprimer les enseignants</p>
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
          <a href="gestion-etudiants.php" class="nav-link"><i class="fas fa-user-graduate me-2"></i>Gestion Étudiants</a>
          <a href="gestion-enseignants.php" class="nav-link active"><i class="fas fa-chalkboard-teacher me-2"></i>Gestion Enseignants</a>
          <a href="classe-filiere.php" class="nav-link"><i class="fas fa-school me-2"></i>Classes & Filières</a>
          <a href="gestion-notes.php" class="nav-link"><i class="fas fa-clipboard-list me-2"></i>Gestion des Notes</a>
          <hr>
          <a href="logout.php" class="nav-link danger text-danger"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="col-lg-9">

      <!-- Ajouter enseignant -->
      <div class="info-card mb-4">
        <h4>Ajouter un enseignant</h4>
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif (!empty($success)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <form method="POST">
          <div class="row g-2">
            <div class="col-md-3"><input class="form-control" name="prenom" placeholder="Prénom" required></div>
            <div class="col-md-3"><input class="form-control" name="nom" placeholder="Nom" required></div>
            <div class="col-md-3"><input class="form-control" name="matiere" placeholder="Grade/Département" required></div>
            <div class="col-md-3"><input class="form-control" name="email" placeholder="Identifiant local (ex: paul) ou email" required></div>
          </div>
          <button type="submit" name="add_enseignant" class="btn btn-primary mt-2"><i class="fas fa-plus me-2"></i>Ajouter</button>
        </form>
      </div>

      <!-- Table enseignants -->
      <div class="info-card">
        <h4>Liste des Enseignants</h4>
        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr>
                <th>ID</th><th>Prénom</th><th>Nom</th><th>Matière</th><th>Email</th><th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if(!empty($_SESSION['enseignants']) && is_array($_SESSION['enseignants'])): foreach($_SESSION['enseignants'] as $index => $ens): ?>
              <tr>
                <td><?= $ens['id'] ?></td>
                <td><?= $ens['prenom'] ?></td>
                <td><?= $ens['nom'] ?></td>
                <td><?= $ens['matiere'] ?></td>
                <td><?= $ens['email'] ?></td>
                <td>
                  <!-- Modifier -->
                  <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $index ?>"><i class="fas fa-edit"></i></button>

                  <!-- Supprimer -->
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="index" value="<?= $index ?>">
                    <button type="submit" name="delete_enseignant" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                  </form>

                  <!-- Modal modifier -->
                  <div class="modal fade" id="editModal<?= $index ?>" tabindex="-1">
                    <div class="modal-dialog">
                      <div class="modal-content">
                        <div class="modal-header">
                          <h5 class="modal-title">Modifier Enseignant</h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                          <form method="POST">
                            <input type="hidden" name="index" value="<?= $index ?>">
                            <div class="mb-2"><input class="form-control" name="prenom" value="<?= $ens['prenom'] ?>" required></div>
                            <div class="mb-2"><input class="form-control" name="nom" value="<?= $ens['nom'] ?>" required></div>
                            <div class="mb-2"><input class="form-control" name="matiere" value="<?= $ens['matiere'] ?>" required></div>
                            <div class="mb-2"><input class="form-control" name="email" value="<?= $ens['email'] ?>" required></div>
                            <button type="submit" name="edit_enseignant" class="btn btn-primary">Enregistrer</button>
                          </form>
                        </div>
                      </div>
                    </div>
                  </div>

                </td>
              </tr>
              <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="6" class="text-center">Aucun enseignant</td></tr>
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
