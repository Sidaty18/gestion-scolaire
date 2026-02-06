<?php

// GESTION DE LA SESSION ET DÉCONNEXION AUTOMATIQUE
session_start();

// Durée d'inactivité avant déconnexion (15 minutes)
$timeout = 900; // 15 minutes en secondes

if (isset($_SESSION['LAST_ACTIVITY']) &&
    (time() - $_SESSION['LAST_ACTIVITY'] > $timeout)) {

    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

$_SESSION['LAST_ACTIVITY'] = time();

// UTILISATEUR ACTUEL
require_once __DIR__ . '/../config/auth.php';
require_role(['ETUDIANT']);
require_once __DIR__ . '/../config/database.php';
$user = current_user();

// NOM D'AFFICHAGE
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

// RÉCUPÉRATION DES INFORMATIONS ÉTUDIANT
$stmt = $pdo -> prepare ("
    SELECT e.matricule, e.prenom, e.nom, e.id_classe
    FROM etudiant e
    WHERE e.id_user = ?
    ");
    
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <?php include __DIR__ . '/header_links.php'; ?>
    <title>Recommandation / Justification d'Absence - Établissement Scolaire</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .document-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            width: 90%;
            max-width: 800px;
            padding: 40px;
            position: relative;
            overflow: hidden;
        }

        .school-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #3498db;
        }

        .school-header h1 {
            color: #2c3e50;
            font-size: 24px;
            margin-bottom: 5px;
        }

        .school-header p {
            color: #7f8c8d;
            font-size: 14px;
        }

        .document-type {
            text-align: center;
            margin-bottom: 30px;
        }

        .document-type h2 {
            color: #2980b9;
            font-size: 22px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .form-container {
            margin-bottom: 30px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        label {
            display: block;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 14px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #3498db;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .reason-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .reason-option {
            display: flex;
            align-items: center;
            padding: 10px;
            border: 2px solid #ecf0f1;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .reason-option:hover {
            border-color: #3498db;
            background-color: #f8f9ff;
        }

        .reason-option input[type="radio"] {
            margin-right: 10px;
            width: auto;
        }

        .signature-section {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #ecf0f1;
        }

        .signature-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .signature-box {
            text-align: center;
        }

        .signature-line {
            height: 1px;
            background: #2c3e50;
            margin: 40px 0 10px 0;
        }

        .watermark {
            position: absolute;
            opacity: 0.05;
            font-size: 100px;
            font-weight: bold;
            transform: rotate(-30deg);
            top: 50%;
            left: 50%;
            transform-origin: center;
            white-space: nowrap;
        }

        .submit-btn {
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 25px;
            cursor: pointer;
            font-weight: bold;
            font-size: 16px;
            width: 100%;
            margin-top: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .submit-btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        @media print {
            body {
                background: white;
            }
            
            .document-container {
                box-shadow: none;
                border-radius: 0;
                margin: 0;
                padding: 30px;
            }
            
            .no-print {
                display: none;
            }
            
            input, textarea {
                border: 1px solid #000 !important;
                background: transparent !important;
            }
        }

        @media print {
            body {
                background: white;
            }
            
            .document-container {
                box-shadow: none;
                border-radius: 0;
                margin: 0;
                padding: 30px;
            }
            
            .no-print {
                display: none;
            }
            
            input, textarea {
                border: 1px solid #000 !important;
                background: transparent !important;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 15px;
            }

            .document-container {
                width: 95%;
                padding: 25px;
                border-radius: 12px;
            }

            .school-header {
                margin-bottom: 20px;
                padding-bottom: 15px;
            }

            .school-header h1 {
                font-size: 20px;
                margin-bottom: 3px;
            }

            .school-header p {
                font-size: 12px;
            }

            .document-type {
                margin-bottom: 20px;
            }

            .document-type h2 {
                font-size: 18px;
                letter-spacing: 0.5px;
            }

            .form-row {
                gap: 15px;
            }

            .form-group {
                margin-bottom: 12px;
            }

            label {
                font-size: 13px;
                margin-bottom: 4px;
            }

            input, select, textarea {
                padding: 10px;
                font-size: 13px;
            }

            textarea {
                min-height: 80px;
            }

            .reason-options {
                gap: 8px;
            }

            .reason-option {
                padding: 8px;
                font-size: 13px;
            }

            .submit-btn {
                padding: 12px 24px;
                font-size: 14px;
                margin-top: 15px;
            }

            .signature-row {
                gap: 20px;
            }

            .signature-line {
                margin: 30px 0 8px 0;
            }

            .signature-box p {
                font-size: 13px;
            }

            .watermark {
                font-size: 80px;
                top: 50%;
            }
        }

        @media (max-width: 600px) {
            body {
                padding: 10px;
            }

            .document-container {
                width: 100%;
                padding: 15px;
                border-radius: 10px;
            }

            .school-header {
                margin-bottom: 15px;
                padding-bottom: 10px;
            }

            .school-header h1 {
                font-size: 18px;
            }

            .school-header p {
                font-size: 11px;
            }

            .document-type h2 {
                font-size: 16px;
                letter-spacing: 0px;
            }

            .form-container {
                margin-bottom: 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 10px;
                margin-bottom: 10px;
            }

            .form-group {
                margin-bottom: 10px;
            }

            .form-group p {
                font-size: 12px;
                margin: 0;
            }

            label {
                font-size: 12px;
                margin-bottom: 3px;
            }

            input, select, textarea {
                padding: 8px;
                font-size: 12px;
                border-radius: 6px;
            }

            textarea {
                min-height: 70px;
            }

            .reason-options {
                grid-template-columns: 1fr;
                gap: 6px;
            }

            .reason-option {
                padding: 8px;
                font-size: 12px;
                border-radius: 6px;
            }

            .reason-option input[type="radio"] {
                margin-right: 8px;
            }

            .submit-btn {
                padding: 10px 20px;
                font-size: 13px;
                margin-top: 12px;
                width: 100%;
            }

            .signature-section {
                margin-top: 25px;
                padding-top: 15px;
            }

            .signature-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .signature-box {
                text-align: center;
            }

            .signature-box p {
                font-size: 11px;
            }

            .signature-line {
                margin: 25px 0 6px 0;
            }

            .watermark {
                font-size: 60px;
                top: 50%;
                left: 50%;
            }
        }

        @media (max-width: 380px) {
            .document-container {
                padding: 12px;
            }

            .school-header h1 {
                font-size: 16px;
            }

            .document-type h2 {
                font-size: 14px;
            }

            label {
                font-size: 11px;
            }

            input, select, textarea {
                padding: 6px;
                font-size: 11px;
            }

            .reason-option {
                padding: 6px;
                font-size: 11px;
            }

            .submit-btn {
                padding: 8px 16px;
                font-size: 12px;
            }

            .signature-box p {
                font-size: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="document-container">
        <div class="watermark">OFFICIEL</div>
        
        <div class="school-header">
            <h1>ÉDU-CONNECT ACADEMY</h1>
        </div>
        
        <div class="document-type">
            <h2>Acceuil Reclamations Administration</h2>
        </div>
        
        <form id="absenceForm">
            <div class="form-container">
                <div class="form-row">
                    <div class="form-group">
                        <p class="mb-1"><strong>Nom<br></strong> <?= htmlspecialchars($displayName) ?></p>
                    </div>
                    <div class="form-group">
                         <p class="mb-1"><strong>Niveau/Classe<br></strong> <?= htmlspecialchars($nom_classe ?? 'N/A') ?></p>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <p class="mb-1"><strong>Matricule<br></strong> <?= htmlspecialchars($matricule) ?></p>
                    </div>
                    <div class="form-group">
                        <label for="date">Date Actuelle</label>
                        <input type="date" id="date" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Type de document</label>
                    <div class="reason-options">
                        <label class="reason-option">
                            <input type="radio" name="documentType" value="recommandation" required> Reclamation
                        </label>
                        <label class="reason-option">
                            <input type="radio" name="documentType" value="justification" required> Justification d'absence
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="absenceDates">Dates concernées *</label>
                    <input type="text" id="absenceDates" required>
                </div>
                
                <div class="form-group full-width">
                    <label for="reason">Motif / Raison *</label>
                    <textarea id="reason" placeholder="Veuillez détailler le motif de l'absence ou de la reclamation..." required></textarea>
                </div>
                
                <div class="form-group full-width">
                    <label for="additionalInfo">Informations complémentaires</label>
                    <textarea id="additionalInfo" placeholder="Tout autre détail pertinent..."></textarea>
                </div>
            </div>
            
            <div class="signature-section">
                <div class="signature-row">
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <p>Signature du Parent / Tuteur</p>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <p>Cachet de l'Établissement</p>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="submit-btn no-print" style="background: #3498db;">Générer le Document</button>
            <button type="submit" class="submit-btn btn-danger" onclick="window.history.back()" style="background: #db343c;">Retour</button>
        </form>
    </div>

    <script>
        // Remplir automatiquement la date du jour
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('date').value = today;
        });

        // Gestion de la soumission du formulaire
        document.getElementById('absenceForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Récupérer les valeurs
            const studentName = document.getElementById('studentName').value.trim();
            const studentClass = document.getElementById('studentClass').value;
            const studentId = document.getElementById('studentId').value.trim();
            const date = document.getElementById('date').value;
            const documentTypeElement = document.querySelector('input[name="documentType"]:checked');
            const absenceDates = document.getElementById('absenceDates').value.trim();
            const reason = document.getElementById('reason').value.trim();
            const additionalInfo = document.getElementById('additionalInfo').value.trim();
            
            // Validation basique
            if (!studentName || !studentClass || !documentTypeElement || !absenceDates || !reason) {
                alert('Veuillez remplir tous les champs obligatoires.');
                return;
            }
            
            const documentType = documentTypeElement.value;
            
            // Formater la date
            const dateObj = new Date(date);
            const formattedDate = dateObj.toLocaleDateString('fr-FR', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
            
            // Créer le contenu du document
            let documentTitle = documentType === 'recommandation' ? 'RECOMMANDATION' : 'JUSTIFICATION D\'ABSENCE';
            
            let documentContent = `
                <div style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; max-width: 800px; margin: 0 auto; padding: 40px;">
                    <div style="text-align: center; margin-bottom: 30px;">
                        <h1 style="color: #2c3e50; font-size: 24px; margin-bottom: 5px;">ÉTABLISSEMENT SCOLAIRE RÉPUBLICAIN</h1>
                        <p style="color: #7f8c8d; font-size: 14px;">Ministère de l'Éducation Nationale - République du Sénégal</p>
                    </div>
                    
                    <div style="text-align: center; margin-bottom: 30px;">
                        <h2 style="color: #2980b9; font-size: 22px; font-weight: bold; text-transform: uppercase;">${documentTitle}</h2>
                    </div>
                    
                    <div style="margin-bottom: 30px;">
                        <p style="margin-bottom: 15px;"><strong>Élève :</strong> ${this.escapeHtml(studentName)}</p>
                        <p style="margin-bottom: 15px;"><strong>Classe :</strong> ${this.escapeHtml(studentClass)}</p>
                        <p style="margin-bottom: 15px;"><strong>Numéro :</strong> ${studentId ? this.escapeHtml(studentId) : 'Non spécifié'}</p>
                        <p style="margin-bottom: 15px;"><strong>Date du document :</strong> ${formattedDate}</p>
                        <p style="margin-bottom: 15px;"><strong>Dates concernées :</strong> ${this.escapeHtml(absenceDates)}</p>
                    </div>
                    
                    <div style="margin-bottom: 30px;">
                        <h3 style="margin-bottom: 10px; color: #2c3e50;">Motif :</h3>
                        <p style="line-height: 1.6; padding: 15px; background: #f8f9ff; border-radius: 8px; border-left: 4px solid #3498db;">${this.escapeHtml(reason)}</p>
                    </div>
                    
                    ${additionalInfo ? `
                    <div style="margin-bottom: 30px;">
                        <h3 style="margin-bottom: 10px; color: #2c3e50;">Informations complémentaires :</h3>
                        <p style="line-height: 1.6; padding: 15px; background: #f8f9fa; border-radius: 8px;">${this.escapeHtml(additionalInfo)}</p>
                    </div>
                    ` : ''}
                    
                    <div style="margin-top: 50px; padding-top: 30px; border-top: 2px solid #ecf0f1;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 50px;">
                            <div style="text-align: center;">
                                <div style="height: 1px; background: #2c3e50; margin: 40px 0 10px 0;"></div>
                                <p>Signature du Parent / Tuteur</p>
                            </div>
                            <div style="text-align: center;">
                                <div style="height: 1px; background: #2c3e50; margin: 40px 0 10px 0;"></div>
                                <p>Cachet de l'Établissement</p>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Créer une nouvelle fenêtre pour l'impression
            const printWindow = window.open('', '_blank');
            if (!printWindow) {
                alert('Veuillez autoriser les fenêtres contextuelles pour imprimer le document.');
                return;
            }
            
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>${documentTitle} - ${this.escapeHtml(studentName)}</title>
                    <style>
                        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
                        @media print {
                            body { margin: 0; padding: 20px; }
                        }
                    </style>
                </head>
                <body>
                    ${documentContent}
                    <script>
                        window.onload = function() {
                            setTimeout(function() {
                                window.print();
                            }, 500);
                        }
                    <\/script>
                </body>
                </html>
            `);
            printWindow.document.close();
        });

        // Fonction utilitaire pour échapper le HTML
        document.getElementById('absenceForm').escapeHtml = function(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        };

        // Ajouter des exemples pour faciliter la saisie
        document.getElementById('absenceDates').addEventListener('focus', function() {
            if (!this.value) {
                const startDate = new Date();
                const endDate = new Date(startDate);
                endDate.setDate(endDate.getDate() + 3);
                
                const formatDate = (date) => {
                    const day = String(date.getDate()).padStart(2, '0');
                    const month = String(date.getMonth() + 1).padStart(2, '0');
                    const year = date.getFullYear();
                    return `${day}/${month}/${year}`;
                };
                
                this.value = `Du ${formatDate(startDate)} au ${formatDate(endDate)}`;
            }
        });
    </script>
</body>
</html>