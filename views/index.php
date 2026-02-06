<!DOCTYPE html>
<html lang="fr">
<head>
  <?php include __DIR__ . '/header_links.php'; ?>
  <title>Connexion - Plateforme Scolaire</title>

  <style>
    body {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Segoe UI', sans-serif;
      padding: 20px;
      margin: 0;
    }
    .auth-container {
      border-radius: 20px;
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
      background: white;
      overflow: hidden;
      width: 100%;
      max-width: 900px;
      display: flex;
      flex-wrap: wrap;
      min-height: auto;
      max-height: none;
    }
    .auth-left {
      background: linear-gradient(135deg, #4338ca 0%, #5b21b6 100%);
      color: white;
      padding: 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
    }
    .auth-right { padding: 40px; }
    .school-logo { width: 120px; height: 120px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.2); overflow: hidden; }
    .school-logo i { font-size: 3.5rem; color: #4338ca; } /* graduation cap icon */
    .auth-left h2 { font-weight: 700; margin-bottom: 12px; font-size: 1.6rem; }
    .auth-left p { opacity: 0.95; line-height: 1.6; margin-bottom: 18px; max-width: 320px; }
    .features { list-style: none; padding: 0; margin: 0; }
    .features li { margin-bottom: 12px; display: flex; align-items: center; gap: 12px; font-size: 0.95rem; }
    .features i { background: rgba(255,255,255,0.15); width: 34px; height: 34px; border-radius: 50%; display:flex; align-items:center; justify-content:center; color:#fff; }
    .form-control:focus { border-color: #4338ca; box-shadow: 0 0 0 0.25rem rgba(67,56,202,0.12); }
    .btn-login { background: #4338ca; border: none; padding: 12px; font-weight: 600; font-size: 1.05rem; transition: background 0.3s ease; }
    .btn-login:hover { background: #3730a3; }
    .forgot-link { color: #4338ca; text-decoration: none; font-size: 0.9rem; }
    .forgot-link:hover { text-decoration: underline; }
    .input-group-text { background-color: #f8f9fa; border-right: none; }
    
    @media (max-width: 992px) {
      .auth-container {
        max-width: 100%;
        flex-direction: column;
        min-height: auto;
      }

      .auth-left {
        padding: 30px 20px;
        min-width: 100%;
      }

      .auth-right {
        padding: 30px 20px;
        min-width: 100%;
      }

      .auth-left h2 {
        font-size: 1.4rem;
      }

      .auth-left p {
        font-size: 0.95rem;
      }

      .school-logo {
        width: 100px;
        height: 100px;
      }

      .school-logo i {
        font-size: 2.8rem;
      }

      .features li {
        font-size: 0.9rem;
      }
    }

    @media (max-width: 768px) {
      body {
        padding: 10px;
      }

      .auth-container {
        max-width: 100%;
        border-radius: 15px;
        min-height: auto;
        overflow: visible;
      }

      .auth-left {
        padding: 20px 15px;
        min-width: 100%;
      }

      .auth-right {
        padding: 20px 15px;
        min-width: 100%;
        overflow: visible;
      }

      .auth-left h2 {
        font-size: 1.2rem;
        margin-bottom: 10px;
        overflow: visible;
        white-space: normal;
        word-wrap: break-word;
      }

      .auth-left p {
        font-size: 0.9rem;
        margin-bottom: 15px;
        overflow: visible;
        white-space: normal;
        word-wrap: break-word;
      }

      .school-logo {
        width: 90px;
        height: 90px;
        margin-bottom: 15px;
      }

      .school-logo i {
        font-size: 2.5rem;
      }

      .features {
        margin-top: 10px;
      }

      .features li {
        margin-bottom: 10px;
        font-size: 0.85rem;
        gap: 10px;
      }

      .features i {
        width: 30px;
        height: 30px;
        font-size: 0.8rem;
      }

      .form-label {
        font-size: 0.95rem;
        margin-bottom: 3px;
        display: block;
        width: 100%;
      }

      .form-select, .form-control {
        font-size: 0.95rem;
        padding: 0.5rem 0.75rem;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
      }

      .input-group {
        width: 100%;
        display: flex;
      }

      .input-group-text {
        padding: 0.5rem 0.75rem;
        flex-shrink: 0;
      }

      .input-group-text i {
        font-size: 0.9rem;
      }

      .alert {
        font-size: 0.9rem;
        padding: 0.75rem;
        width: 100%;
        box-sizing: border-box;
      }

      .btn-login {
        padding: 0.6rem;
        font-size: 0.95rem;
        width: 100%;
        box-sizing: border-box;
      }

      .forgot-link {
        font-size: 0.85rem;
      }

      h3 {
        font-size: 1.2rem;
        overflow: visible;
        white-space: normal;
        word-wrap: break-word;
      }

      .text-center.text-muted {
        overflow: visible;
        white-space: normal;
        word-wrap: break-word;
      }

      .w-100 {
        width: 100%;
        max-width: 100%;
      }
    }

    @media (max-width: 576px) {
      body {
        padding: 5px;
        margin: 0;
        min-height: 100vh;
      }

      .auth-container {
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        min-height: auto;
        max-height: none;
        overflow: visible;
        flex-direction: column;
      }

      .row {
        width: 100%;
        flex-direction: column;
      }

      .col-lg-6 {
        flex: 0 0 100%;
        min-width: 100%;
        max-width: 100%;
        width: 100%;
      }

      .auth-left {
        padding: 15px 10px;
        min-width: 100%;
        display: none !important;
      }

      .auth-right {
        padding: 15px 10px;
        min-width: 100%;
        width: 100%;
        flex: 0 0 100%;
        max-width: 100%;
      }

      .auth-left h2 {
        font-size: 1rem;
        margin-bottom: 8px;
      }

      .auth-left p {
        font-size: 0.8rem;
        margin-bottom: 10px;
        max-width: 100%;
      }

      .school-logo {
        width: 80px;
        height: 80px;
        margin-bottom: 12px;
      }

      .school-logo i {
        font-size: 2.2rem;
      }

      .features li {
        margin-bottom: 8px;
        font-size: 0.8rem;
        gap: 8px;
      }

      .features i {
        width: 28px;
        height: 28px;
        font-size: 0.75rem;
      }

      h3 {
        font-size: 1.05rem;
        margin-bottom: 8px;
        overflow: visible;
        white-space: normal;
        word-wrap: break-word;
      }

      .text-center.text-muted {
        font-size: 0.8rem;
        margin-bottom: 12px;
        overflow: visible;
        white-space: normal;
        word-wrap: break-word;
      }

      .mb-3 {
        margin-bottom: 10px;
      }

      .mb-4 {
        margin-bottom: 10px;
      }

      .form-label {
        font-size: 0.9rem;
        margin-bottom: 2px;
        display: block;
        width: 100%;
      }

      .form-select, .form-control {
        font-size: 0.9rem;
        padding: 0.4rem 0.5rem;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
      }

      .input-group {
        width: 100%;
        display: flex;
      }

      .input-group-text {
        padding: 0.4rem 0.5rem;
        flex-shrink: 0;
      }

      .input-group-text i {
        font-size: 0.8rem;
      }

      .alert {
        font-size: 0.85rem;
        padding: 0.5rem;
        width: 100%;
        box-sizing: border-box;
      }

      .btn-login {
        padding: 0.5rem;
        font-size: 0.9rem;
        width: 100%;
        box-sizing: border-box;
      }

      .forgot-link {
        font-size: 0.8rem;
      }

      .w-100 {
        width: 100%;
        max-width: 100%;
      }

      .fw-bold, .fw-semibold {
        font-weight: 600;
      }
    }
  </style>
</head>
<body>

<div class="auth-container">
  <div class="row g-0">
    <!-- Left Column - School Description -->
    <div class="col-lg-6">
      <div class="auth-left">
        <div class="school-logo" aria-hidden="true">
          <!-- Changed to graduation cap icon -->
          <i class="fas fa-graduation-cap" aria-hidden="true"></i>
        </div>

        <h2>EDU-CONNECT SCHOOL</h2>
        <h2>Ecole Supérieure d'Informatique</h2>
        <p>Notre mission est de former les leaders de demain grâce à une éducation innovante et pratique.</p>

        <ul class="features mt-3">
          <li><i class="fas fa-check"></i><span>Programmes académiques modernes</span></li>
          <li><i class="fas fa-check"></i><span>Enseignants experts</span></li>
          <li><i class="fas fa-check"></i><span>Infrastructure technologique</span></li>
          <li><i class="fas fa-check"></i><span>Stages & partenariats</span></li>
        </ul>
      </div>
    </div>

    <!-- Right Column - Login Form -->
    <div class="col-lg-6">
      <div class="auth-right">
        <h3 class="text-center fw-bold mb-2">Connexion à votre compte</h3>
        <p class="text-center text-muted mb-4">Veuillez vous connecter à votre espace sécurisé</p>

        <form method="post" action="../controllers/login.php" id="loginForm" novalidate>
          <!-- Role Selection -->
          <div class="mb-3">
            <label for="role" class="form-label fw-bold">Je suis :</label>
            <select id="role" name="role" class="form-select">
              <option value="student">Étudiant</option>
              <option value="teacher">Enseignant</option>
              <option value="admin">Administrateur</option>
            </select>
          </div>

          <!-- Student-specific field -->
          <div id="studentFields" class="mb-3">
            <label for="studentId" class="form-label fw-semibold">Matricule <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-id-card"></i></span>
              <input type="text" id="studentId" name="student_id" class="form-control" placeholder="Ex: ETU12345" />
            </div>
          </div>

          <!-- Teacher-specific field -->
          <div id="teacherFields" class="mb-3" style="display:none;">
            <label for="teacherId" class="form-label fw-semibold">Id Enseignant <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-chalkboard-teacher"></i></span>
              <input type="text" id="teacherId" name="teacher_id" class="form-control" placeholder="Ex: ENS9876" />
            </div>
          </div>

          <!-- Common fields -->
          <div class="mb-3">
            <label for="email" class="form-label fw-semibold">Adresse e-mail <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-envelope"></i></span>
              <input type="email" id="email" name="email" class="form-control" placeholder="exemple@ecole.com" />
            </div>
          </div>

          <div class="mb-4">
            <label for="password" class="form-label fw-semibold">Mot de passe <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-lock"></i></span>
              <input type="password" id="password" name="password" class="form-control" placeholder="" />
              <span class="input-group-text" id="togglePassword" style="cursor:pointer;">
                <i id="eyeIcon" class="fas fa-eye"></i>
              </span>
            </div>
          </div>

          <?php if(!empty($_GET['error'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
          <?php endif; ?>

          <button type="submit" class="btn btn-login w-100 mb-3">
            <i class="fas fa-sign-in-alt me-2"></i>Se connecter
          </button>

          <div class="text-center">
            <a href="#" class="forgot-link">Mot de passe oublié ?</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  // Utilisation d'un écouteur plutôt que onchange inline pour fiabilité
  const roleEl = document.getElementById('role');
  const studentFields = document.getElementById('studentFields');
  const teacherFields = document.getElementById('teacherFields');
  const studentInput = document.getElementById('studentId');
  const teacherInput = document.getElementById('teacherId');

  function toggleFields() {
    const role = roleEl.value;

    if (role === 'student') {
      studentFields.style.display = 'block';
      teacherFields.style.display = 'none';
      studentInput.required = true;
      teacherInput.required = false;
    } else if (role === 'teacher') {
      studentFields.style.display = 'none';
      teacherFields.style.display = 'block';
      studentInput.required = false;
      teacherInput.required = true;
    } else { // admin
      studentFields.style.display = 'none';
      teacherFields.style.display = 'none';
      studentInput.required = false;
      teacherInput.required = false;
    }
  }

  // Validation email simple
  function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(String(email).toLowerCase());
  }

  // Toggle show/hide password
  (function(){
    const pwd = document.getElementById('password');
    const toggle = document.getElementById('togglePassword');
    const eye = document.getElementById('eyeIcon');
    if (!pwd || !toggle || !eye) return;
    toggle.addEventListener('click', function(){
      if (pwd.type === 'password'){
        pwd.type = 'text';
        eye.classList.remove('fa-eye');
        eye.classList.add('fa-eye-slash');
      } else {
        pwd.type = 'password';
        eye.classList.remove('fa-eye-slash');
        eye.classList.add('fa-eye');
      }
    });
  })();

  // Validation côté client avant submit
  document.getElementById('loginForm').addEventListener('submit', function(e){
    const role = roleEl.value;
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value.trim();
    const studentIdVal = studentInput.value.trim();
    const teacherIdVal = teacherInput.value.trim();

    if (!email || !password) {
      e.preventDefault();
      alert('⚠️ Veuillez remplir tous les champs obligatoires.');
      return;
    }

    if (!validateEmail(email)) {
      e.preventDefault();
      alert('⚠️ Veuillez entrer une adresse e-mail valide.');
      return;
    }

    if (role === 'student' && !studentIdVal) {
      e.preventDefault();
      alert('⚠️ Le matricule étudiant est requis.');
      return;
    }

    if (role === 'teacher' && !teacherIdVal) {
      e.preventDefault();
      alert('⚠️ L\'identifiant enseignant est requis.');
      return;
    }
    // laisse l'envoi vers controllers/login.php
  });

  // Initialisation
  document.addEventListener('DOMContentLoaded', function(){
    // s'assurer que toggleFields est appelé au chargement
    toggleFields();
    // et que le changement ultérieur déclenche toggleFields
    roleEl.addEventListener('change', toggleFields);
  });
</script>

<?php include __DIR__ . '/footer_links.php'; ?>
</body>
</html>