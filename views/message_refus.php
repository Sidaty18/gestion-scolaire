<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <?php include __DIR__.'/header_links.php'; ?>
  <title>Accès refusé</title>
  <style>
    body { background: linear-gradient(135deg, #f8fbff 0%, #eef4ff 100%); font-family: 'Segoe UI', sans-serif; padding: 20px; }
    .container { max-width: 100%; padding: 20px; }
    .alert { border-radius: 12px; padding: 20px; }
    .alert h4 { font-size: 1.3rem; margin-bottom: 10px; }
    .alert p { font-size: 1rem; margin-bottom: 15px; }
    .btn { font-size: 1rem; padding: 10px 20px; margin-top: 10px; }

    @media (max-width: 992px) {
      body { padding: 15px; }
      .container { padding: 15px; }
      .alert { padding: 15px; }
      .alert h4 { font-size: 1.1rem; }
      .alert p { font-size: 0.9rem; }
      .btn { font-size: 0.9rem; padding: 8px 16px; }
    }

    @media (max-width: 768px) {
      body { padding: 10px; }
      .container { padding: 10px; margin: 0; }
      .alert { padding: 12px; border-radius: 8px; }
      .alert h4 { font-size: 1rem; margin-bottom: 8px; }
      .alert p { font-size: 0.85rem; margin-bottom: 10px; }
      .btn { font-size: 0.85rem; padding: 6px 12px; margin-top: 8px; display: block; width: 100%; }
    }

    @media (max-width: 576px) {
      body { padding: 8px; }
      .container { padding: 8px; margin: 0 auto; }
      .mt-5 { margin-top: 1rem !important; }
      .alert { padding: 10px; border-radius: 8px; margin-top: 0; }
      .alert h4 { font-size: 0.95rem; margin-bottom: 8px; }
      .alert p { font-size: 0.8rem; margin-bottom: 8px; }
      .btn { font-size: 0.8rem; padding: 5px 10px; margin-top: 6px; width: 100%; display: block; }
      .text-center { text-align: center; }
    }
  </style>
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="alert alert-danger text-center">
    <h4>Accès refusé 🚫</h4>
    <p>Vous n’avez pas les droits nécessaires pour accéder à cette page.</p>
    <a href="javascript:history.back()" class="btn btn-primary mt-3">Retour</a>
    <a href="logout.php" class="btn btn-outline-danger mt-3">Déconnexion</a>
  </div>
</div>
</body>
</html>
