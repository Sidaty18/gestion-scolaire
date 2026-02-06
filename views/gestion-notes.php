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

// Récupération des notes depuis la table note
$stmt = $pdo->query("SELECT n.*, m.nom_matiere, e.nom AS etu_nom, e.prenom AS etu_prenom, u.username AS enseignant_username
  FROM note n
  LEFT JOIN matiere m ON n.id_matiere = m.id_matiere
  LEFT JOIN etudiant e ON n.matricule = e.matricule
  LEFT JOIN utilisateur u ON n.created_by = u.id_user
  ORDER BY n.created_at DESC
");
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<?php include __DIR__ . '/header_links.php'; ?>
<title>Gestion des Notes</title>
<style>
/* ======= CSS inchangé ======= */
body { background: linear-gradient(135deg, #f8fbff 0%, #eef4ff 100%); font-family: 'Segoe UI', sans-serif; padding: 20px; }
.dashboard-header { background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%); color: white; border-radius: 15px; padding: 25px; margin-bottom: 30px; box-shadow: 0 4px 20px rgba(37, 99, 235, 0.3);}
.sidebar { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);}
.nav-link { color: #2563eb !important; font-weight: 500; padding: 10px 15px; border-radius: 8px; margin-bottom: 8px;}
.nav-link:hover, .nav-link.active { background: #2563eb; color: white !important;}
.info-card { background: white; border-radius: 12px; padding: 20px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);}
.table thead { background: #2563eb; color: white;}
.btn-primary { background: #2563eb; border: none;}
.btn-primary:hover { background: #1e40af;}
.btn-validate { background: #16a34a; color: white; border: none;}
.btn-validate:hover { background: #15803d;}
.btn-reject { background: #dc2626; color: white; border: none;}
.btn-reject:hover { background: #b91c1c;}
.badge-valid { background: #16a34a; color: white; padding: 5px 10px; border-radius: 12px;}
.badge-reject { background: #dc2626; color: white; padding: 5px 10px; border-radius: 12px;}
.badge-wait { background: #f59e0b; color: white; padding: 5px 10px; border-radius: 12px;}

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
        <h1><i class="fas fa-clipboard-list me-3"></i>Gestion des Notes</h1>
        <p class="mb-0 opacity-90">Valider ou refuser les notes des étudiants</p>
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
          <a href="gestion-enseignants.php" class="nav-link"><i class="fas fa-chalkboard-teacher me-2"></i>Gestion Enseignants</a>
          <a href="classe-filiere.php" class="nav-link"><i class="fas fa-school me-2"></i>Classes & Filières</a>
          <a href="gestion-notes.php" class="nav-link active"><i class="fas fa-clipboard-list me-2"></i>Gestion des Notes</a>
          <hr>
          <a href="logout.php" class="nav-link danger text-danger"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="col-lg-9">
      <div class="info-card">
        <h4 class="mb-3"><i class="fas fa-table me-2"></i>Liste des Notes</h4>
        <div class="table-responsive">
          <table class="table table-striped" id="notes-table">
            <thead>
              <tr>
                <th>Étudiant</th>
                <th>Classe</th>
                <th>Matière</th>
                <th>Note</th>
                <th>Validation</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php if(!empty($notes)): foreach($notes as $n): 
              $idNote = intval($n['id_note'] ?? 0);
            ?>
              <tr id="note-row-<?= $idNote ?>">
                <td><?= htmlspecialchars(($n['etu_prenom'] ?? '') . ' ' . ($n['etu_nom'] ?? '')) ?></td>
                <td>
                  <?php
                    $clsName = '';
                    if (!empty($n['matricule'])) {
                      $s = $pdo->prepare('SELECT c.nom_classe FROM etudiant e LEFT JOIN classe c ON e.id_classe = c.id_classe WHERE e.matricule = ? LIMIT 1');
                      $s->execute([$n['matricule']]);
                      $r = $s->fetch();
                      $clsName = $r['nom_classe'] ?? '';
                    }
                    echo htmlspecialchars($clsName);
                  ?>
                </td>
                <td>
  <?= htmlspecialchars($n['nom_matiere'] ?? '') ?>
</td>

                <td><?= htmlspecialchars($n['note'] ?? '') ?></td>
                <td id="validation-<?= $idNote ?>">
                  <?php if($n['validated'] == 1): ?>
                    <span class="badge badge-valid">Validée</span>
                  <?php elseif($n['validated'] == 0): ?>
                    <span class="badge badge-wait">En attente</span>
                  <?php else: ?>
                    <span class="badge badge-reject">Rejetée</span>
                  <?php endif; ?>
                </td>
                <td id="actions-<?= $idNote ?>">
                  <?php if($n['validated'] == 0): ?>
                    <button class="btn btn-sm btn-success btn-ajax-validate" data-id="<?= $idNote ?>" data-action="validate" title="Valider"><i class="fas fa-check"></i></button>
                    <button class="btn btn-sm btn-danger btn-ajax-validate" data-id="<?= $idNote ?>" data-action="reject" title="Rejeter"><i class="fas fa-times"></i></button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; else: ?>
              <tr><td colspan="6" class="text-center">Aucune note</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/footer_links.php'; ?>

<script>
// Attach AJAX handlers to validate/reject buttons
document.addEventListener('DOMContentLoaded', function(){
  function handleResponse(data, id) {
    const valCell = document.getElementById('validation-' + id);
    const actionsCell = document.getElementById('actions-' + id);
    if (!valCell || !actionsCell) return;

    if (data && data.success) {
      if (parseInt(data.validated) === 1) {
        valCell.innerHTML = '<span class="badge badge-valid">Validée</span>';
      } else {
        valCell.innerHTML = '<span class="badge badge-reject">Rejetée</span>';
      }
      // remove action buttons
      actionsCell.innerHTML = '';
    } else {
      alert('Erreur: ' + (data && data.message ? data.message : 'Opération échouée'));
    }
  }

  async function sendAction(id, action) {
    try {
      const formData = new FormData();
      formData.append('id_note', id);
      formData.append('action', action);
      const resp = await fetch('../views/validate_notes.php', {
        method: 'POST',
        headers: {'X-Requested-With': 'XMLHttpRequest'},
        body: formData,
        credentials: 'same-origin'
      });

      const text = await resp.text();

      // Try to parse JSON, if fails show raw HTML/text (useful for debugging)
      let json;
      try {
        json = JSON.parse(text);
      } catch (parseErr) {
        // server returned HTML (likely a redirect/login or error page)
        console.error('Response was not JSON:', text);
        alert('Réponse inattendue du serveur. Voir console pour détails.');
        return;
      }

      handleResponse(json, id);
    } catch (err) {
      alert('Erreur réseau: ' + err.message);
    }
  }

  document.querySelectorAll('.btn-ajax-validate').forEach(btn => {
    btn.addEventListener('click', function(e){
      const id = this.getAttribute('data-id');
      const action = this.getAttribute('data-action');
      if (!id || !action) return;
      // confirm action
      const msg = action === 'validate' ? 'Confirmer la validation de cette note ?' : 'Confirmer le rejet de cette note ?';
      if (!confirm(msg)) return;
      // send AJAX
      sendAction(id, action);
    });
  });
});
</script>


</body>
</html>
