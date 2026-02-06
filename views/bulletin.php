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
require_role(['ETUDIANT']);
require_once __DIR__ . '/../config/database.php';

$user = current_user();

/* ===== INFOS ÉTUDIANT CONNECTÉ ===== */
$stmt = $pdo->prepare("
  SELECT e.matricule, e.prenom, e.nom, c.nom_classe, f.nom_filiere
  FROM etudiant e
  JOIN classe c ON e.id_classe = c.id_classe
  JOIN filiere f ON c.id_filiere = f.id_filiere
  WHERE e.id_user = ?
");
$stmt->execute([$user['id_user']]);
$etudiant = $stmt->fetch();

/* ===== NOTES VALIDÉES PAR SEMESTRE ===== */
$bulletinData = [];

for ($s = 1; $s <= 2; $s++) {
    $stmt = $pdo->prepare("
        SELECT m.nom_matiere, m.coefficient, n.note, n.type
        FROM note n
        JOIN matiere m ON n.id_matiere = m.id_matiere
        WHERE n.matricule = ?
        AND n.semestre = ?
        AND (n.type IN ('DS', 'CC') OR (n.type = 'EXAM' AND n.validated = 1))
    ");
    $stmt->execute([$etudiant['matricule'], $s]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grades = [];

    // Regrouper notes par matière
    $subjects = [];
    foreach ($notes as $n) {
        $matiere = $n['nom_matiere'];
        if (!isset($subjects[$matiere])) {
            $subjects[$matiere] = [
                'devoir' => ['total' => 0, 'coef' => 0],
                'exam' => ['total' => 0, 'coef' => 0]
            ];
        }

        if ($n['type'] == 'EXAM') {
            $subjects[$matiere]['exam']['total'] += $n['note'] * $n['coefficient'];
            $subjects[$matiere]['exam']['coef']  += $n['coefficient'];
        } else { // DS ou CC
            $subjects[$matiere]['devoir']['total'] += $n['note'] * $n['coefficient'];
            $subjects[$matiere]['devoir']['coef']  += $n['coefficient'];
        }
    }

    // Calculer moyennes par matière et appréciation
    foreach ($subjects as $matiere => $vals) {
        $moyDevoir = $vals['devoir']['coef'] ? round($vals['devoir']['total'] / $vals['devoir']['coef'], 2) : 0;
        $moyExam = $vals['exam']['coef'] ? round($vals['exam']['total'] / $vals['exam']['coef'], 2) : 0;
        $average = round($moyDevoir * 0.3 + $moyExam * 0.7, 2);

        $appreciation =
            ($average >= 16 ? 'Excellent' :
            ($average >= 14 ? 'Très Bien' :
            ($average >= 12 ? 'Bien' :
            ($average >= 10 ? 'Passable' : 'Insuffisant'))));

        $grades[] = [
            'subject' => $matiere,
            'devoir' => $moyDevoir,
            'exam' => $moyExam,
            'appreciation' => $appreciation
        ];
    }

    // Moyenne générale du semestre
    $totalAverage = count($grades) ? round(array_sum(array_map(fn($g)=>$g['devoir']*0.3+$g['exam']*0.7, $grades))/count($grades),2) : 0;

    $bulletinData[$s] = [
        'grades' => $grades,
        'average' => $totalAverage,
        'generalAppreciation' =>
            ($totalAverage >= 16 ? "Félicitations du conseil de classe." :
            ($totalAverage >= 14 ? "Très bon travail, continuez." :
            ($totalAverage >= 12 ? "Bon ensemble, peut mieux faire." :
            ($totalAverage >= 10 ? "Résultats passables, plus d'efforts attendus." :
                              "Résultats insuffisants, travail sérieux recommandé."))))
    ];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <?php include __DIR__ . '/header_links.php'; ?>
    <title>Bulletin de Notes - Établissement Scolaire</title>
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .bulletin-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            width: 90%;
            max-width: 800px;
            padding: 30px;
            position: relative;
            overflow: hidden;
        }

        .school-header {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid #667eea;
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

        .student-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 25px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-weight: bold;
            color: #2c3e50;
            font-size: 12px;
            margin-bottom: 3px;
            text-transform: uppercase;
        }

        .info-value {
            color: #34495e;
            font-size: 14px;
        }

        .period-selector {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
            gap: 10px;
        }

        .period-btn {
            padding: 8px 16px;
            border: 2px solid #667eea;
            background: white;
            color: #667eea;
            border-radius: 25px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .period-btn.active, .period-btn:hover {
            background: #667eea;
            color: white;
        }

        .grades-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        .grades-table th {
            background: #667eea;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }

        .grades-table td {
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
        }

        .grades-table tr:last-child td {
            border-bottom: none;
        }

        .grades-table tr:hover {
            background-color: #f8f9fa;
        }

        .subject-name {
            font-weight: 600;
            color: #2c3e50;
        }

        .grade-cell {
            text-align: center;
            font-weight: bold;
            color: #27ae60;
            font-size: 16px;
        }

        .average-row {
            background: #e8f4fd;
            font-weight: bold;
        }

        .average-row .subject-name {
            color: #2980b9;
        }

        .average-row .grade-cell {
            color: #2980b9;
            font-size: 18px;
        }

        .appreciation {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #27ae60;
        }

        .appreciation h3 {
            color: #27ae60;
            margin-bottom: 8px;
            font-size: 16px;
        }

        .appreciation p {
            color: #2c3e50;
            line-height: 1.5;
        }

        .signature {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            padding-top: 10px;
            border-top: none;
            gap: 10px;
            align-items: flex-end;
        }

        .signature-item {
            text-align: center;
            width: 48%;
            padding: 0;
            background: transparent;
            border: none;
        }

        .signature-line {
            height: 1px;
            background: #2c3e50;
            margin: 6px auto 0 auto;
            width: 70%;
        }

        .watermark {
            position: absolute;
            opacity: 0.05;
            font-size: 120px;
            font-weight: bold;
            transform: rotate(-30deg);
            top: 40%;
            left: 50%;
            transform-origin: center;
            white-space: nowrap;
        }

        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            
            .bulletin-container {
                box-shadow: none;
                border-radius: 0;
                margin: 0;
                padding: 12px;
                width: 100%;
                page-break-inside: avoid;
            }

            .no-print {
                display: none;
            }

            /* Reduce spacing to fit on one page */
            .school-header { margin-bottom: 6px; padding-bottom: 6px; }
            .school-header h1 { font-size: 16px; }
            .school-header p { font-size: 11px; }

            .student-info { padding: 8px; gap: 6px; margin-bottom: 6px; grid-template-columns: 1fr 1fr; }
            .info-label { font-size: 10px; }
            .info-value { font-size: 11px; }

            .period-selector { margin-bottom: 6px; gap: 6px; }
            .period-btn { padding: 4px 8px; font-size: 11px; }

            .grades-table { font-size: 11px; margin-bottom: 6px; }
            .grades-table th, .grades-table td { padding: 5px 3px; }

            .appreciation { padding: 8px; margin-bottom: 6px; }
            .appreciation h3 { font-size: 13px; margin-bottom: 3px; }
            .appreciation p { font-size: 11px; }

            .signature { margin-top: 6px; gap: 8px; }
            .signature-item p { margin: 1px 0; font-size: 10px; }

            /* Watermark very faint */
            .watermark { opacity: 0.02; }
        }

        @media (max-width: 768px) {
            .bulletin-container {
                width: 95%;
                padding: 20px;
            }

            .school-header h1 {
                font-size: 20px;
            }

            .school-header p {
                font-size: 12px;
            }

            .student-info {
                grid-template-columns: 1fr;
                gap: 12px;
                padding: 12px;
            }

            .info-label {
                font-size: 11px;
            }

            .info-value {
                font-size: 13px;
            }

            .period-selector {
                flex-wrap: wrap;
                gap: 8px;
            }

            .period-btn {
                padding: 6px 12px;
                font-size: 13px;
                flex: 1;
                min-width: 120px;
            }

            /* Tableau responsive */
            .grades-table {
                font-size: 13px;
            }

            .grades-table th,
            .grades-table td {
                padding: 10px 6px;
            }

            .grades-table th {
                font-size: 12px;
            }

            .grade-cell {
                font-size: 14px;
            }

            .average-row .grade-cell {
                font-size: 16px;
            }

            .appreciation {
                padding: 12px;
            }

            .appreciation h3 {
                font-size: 14px;
                margin-bottom: 6px;
            }

            .appreciation p {
                font-size: 13px;
            }

            .signature {
                flex-direction: row;
                gap: 12px;
                margin-top: 12px;
                align-items: center;
            }

            .signature-item {
                width: 48%;
            }

            .signature-item p {
                font-size: 12px;
            }

            .watermark {
                font-size: 80px;
                top: 50%;
            }
        }

        @media (max-width: 500px) {
            body {
                padding: 10px;
            }

            .bulletin-container {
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
                margin-bottom: 3px;
            }

            .school-header p {
                font-size: 11px;
            }

            .student-info {
                grid-template-columns: 1fr;
                gap: 10px;
                margin-bottom: 15px;
                padding: 10px;
            }

            .info-item {
                display: flex;
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
            }

            .info-label {
                font-size: 10px;
                margin-bottom: 0;
                flex: 0 0 45%;
            }

            .info-value {
                font-size: 12px;
                text-align: right;
                flex: 0 0 55%;
            }

            .period-selector {
                flex-direction: column;
                gap: 6px;
                margin-bottom: 15px;
            }

            .period-btn {
                width: 100%;
                padding: 8px 12px;
                font-size: 12px;
            }

            /* Table mobile: Design en liste */
            .grades-table {
                display: block;
                margin-bottom: 15px;
                font-size: 12px;
            }

            .grades-table thead {
                display: none;
            }

            .grades-table tbody tr {
                display: block;
                border: 1px solid #ecf0f1;
                border-radius: 8px;
                margin-bottom: 10px;
                padding: 10px;
                background: white;
            }

            .grades-table tbody tr:hover {
                background-color: #f8f9fa;
            }

            .grades-table td {
                display: flex;
                justify-content: space-between;
                padding: 6px 0;
                border-bottom: none;
                border-bottom: 1px solid #ecf0f1;
            }

            .grades-table td:last-child {
                border-bottom: none;
            }

            .grades-table td::before {
                content: attr(data-label);
                font-weight: bold;
                color: #667eea;
                margin-right: 10px;
            }

            .subject-name {
                display: block;
                width: 100%;
                padding: 8px 0;
                margin-bottom: 8px;
                font-weight: bold;
                color: #2c3e50;
                border-bottom: 1px solid #ecf0f1;
            }

            .subject-name::before {
                content: none !important;
            }

            .grade-cell {
                font-size: 13px;
                color: #27ae60;
                font-weight: bold;
            }

            /* Moyenne générale */
            .grades-table tfoot tr {
                display: block;
                border: 2px solid #2980b9;
                border-radius: 8px;
                padding: 12px;
                background: #e8f4fd;
                margin-bottom: 10px;
            }

            .average-row .subject-name {
                color: #2980b9;
                border-bottom: none;
                margin-bottom: 0;
                padding: 0;
            }

            .average-row .subject-name::before {
                content: none;
            }

            .average-row .grade-cell {
                color: #2980b9;
                font-size: 16px;
                padding: 6px 0;
            }

            .average-row td {
                display: flex;
                justify-content: space-between;
                padding: 0;
            }

            .appreciation {
                padding: 10px;
                margin-bottom: 15px;
            }

            .appreciation h3 {
                font-size: 13px;
                margin-bottom: 6px;
            }

            .appreciation p {
                font-size: 12px;
                line-height: 1.4;
            }

            .signature {
                flex-direction: row;
                gap: 12px;
                margin-top: 12px;
                align-items: center;
            }

            .signature-item {
                width: 48%;
            }

            .signature-line {
                margin: 8px 0 8px 0;
            }

            .signature-item p {
                font-size: 11px;
            }

            .watermark {
                font-size: 60px;
                top: 50%;
                left: 50%;
            }
        }

        /* Boutons d'action responsifs */
        @media (max-width: 768px) {
            .no-print > button {
                padding: 10px 16px !important;
                font-size: 13px !important;
            }

            .no-print:has(button[onclick*="history"]) {
                left: 10px !important;
                bottom: 10px !important;
            }

            .no-print:has(button[onclick*="printBulletin"]) {
                right: 10px !important;
                bottom: 10px !important;
            }
        }

        @media (max-width: 500px) {
            .no-print > button {
                width: 80px !important;
                padding: 8px 12px !important;
                font-size: 11px !important;
            }

            .no-print:has(button[onclick*="history"]) {
                left: 5px !important;
                bottom: 5px !important;
                width: 80px !important;
            }

            .no-print:has(button[onclick*="printBulletin"]) {
                right: 5px !important;
                bottom: 5px !important;
                width: auto !important;
            }
        }
    </style>
</head>
<body>
    <div class="bulletin-container">
        <div class="watermark">OFFICIEL</div>
        
        <div class="school-header">
            <h1>EDU-CONNECT ACADEMIE</h1>
            <p>Ministère de l'Éducation Nationale - République du Sénégal</p>
        </div>
        
        <div class="student-info">
            <div class="info-item">
                <span class="info-label">Nom et Prénom</span>
                <span class="info-value" id="student-name">
                    <?= htmlspecialchars($etudiant['prenom'].' '.$etudiant['nom']) ?>
                </span>
            </div>
            <div class="info-item">
                <span class="info-label">Classe</span>
                <span class="info-value" id="student-class">
                    <?= htmlspecialchars($etudiant['nom_classe']) ?>
                </span>
            </div>
            <div class="info-item">
                <span class="info-label">Année Scolaire</span>
                <span class="info-value">2024 - 2025</span>
            </div>
            <div class="info-item">
                <span class="info-label">Numéro Élève</span>
                <span class="info-value" id="student-id">
                    <?= htmlspecialchars($etudiant['matricule']) ?>
                </span>
            </div>
        </div>
        
        <div class="period-selector no-print">
            <button class="period-btn active" onclick="changePeriod('1')">1er Semestre</button>
            <button class="period-btn" onclick="changePeriod('2')">2ème Semestre</button>
        </div>
        
        <table class="grades-table">
            <thead>
                <tr>
                    <th>Matière</th>
                    <th>Devoir 30%</th>
                    <th>Examen 70%</th>
                    <th>Moyenne</th>
                    <th>Appréciation</th>
                </tr>
            </thead>
            <tbody id="grades-body"></tbody>
            <tfoot>
                <tr class="average-row">
                    <td class="subject-name">MOYENNE GÉNÉRALE</td>
                    <td class="grade-cell" id="general-average"></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
        
        <div class="appreciation">
            <h3>Appréciation Générale du Conseil de Classe</h3>
            <p id="general-appreciation"></p>
        </div>
        
        <div class="signature">
            <div class="signature-item">
                <div style="height: 50px; display: flex; align-items: center; justify-content: center; margin-bottom: 6px;">
                    <svg width="160" height="40" viewBox="0 0 160 40" style="margin: 0 auto;">
                        <path d="M 5 30 Q 15 18 30 20 Q 45 22 55 26 Q 65 30 75 24 Q 85 18 100 22 Q 115 26 130 22 Q 145 18 155 26" 
                              stroke="#2c3e50" stroke-width="1.6" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <p style="font-weight: bold; margin: 6px 0 4px 0;">Le Directeur d'Établissement</p>
                <p style="font-size: 12px; color: #666;">Date: <?= date('d/m/Y') ?></p>
            </div>
            <div class="signature-item">
                <div style="height: 50px; display: flex; align-items: center; justify-content: center; margin-bottom: 6px;">
                    <svg width="160" height="40" viewBox="0 0 160 40" style="margin: 0 auto;">
                        <path d="M 8 30 L 18 22 L 30 30 L 44 26 L 58 34 Q 75 24 95 30 Q 110 34 126 26 Q 140 20 152 30" 
                              stroke="#2c3e50" stroke-width="1.6" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <p style="font-weight: bold; margin: 6px 0 4px 0;">Le Professeur Principal</p>
                <p style="font-size: 12px; color: #666;">Date: <?= date('d/m/Y') ?></p>
            </div>
        </div>
    </div>

<script>
const bulletinData = <?= json_encode($bulletinData, JSON_UNESCAPED_UNICODE); ?>;

function displayGrades(period) {
    const gradesBody = document.getElementById('grades-body');
    const generalAverage = document.getElementById('general-average');
    const generalAppreciation = document.getElementById('general-appreciation');

    gradesBody.innerHTML = '';
    const data = bulletinData[period];

    data.grades.forEach(g => {
        const moyenneMatiere = (g.devoir * 0.3 + g.exam * 0.7).toFixed(2);
        const row = document.createElement('tr');
        row.innerHTML = `
            <td class="subject-name">${g.subject}</td>
            <td class="grade-cell" data-label="Devoir 30%">${g.devoir}/20</td>
            <td class="grade-cell" data-label="Examen 70%">${g.exam}/20</td>
            <td class="grade-cell" data-label="Moyenne">${moyenneMatiere}/20</td>
            <td data-label="Appréciation">${g.appreciation}</td>
        `;
        gradesBody.appendChild(row);
    });

    generalAverage.textContent = data.average + '/20';
    generalAppreciation.textContent = data.generalAppreciation;

    document.querySelectorAll('.period-btn').forEach(btn => btn.classList.remove('active'));
    event?.target?.classList.add('active');
}

window.onload = () => displayGrades('1');

function changePeriod(period) {
    displayGrades(period);
}

function printBulletin() {
    window.print();
}
</script>

    <div style="position: fixed; bottom: 20px; right: 20px; z-index: 1000;" class="no-print">
        <button onclick="printBulletin()" style="background: #27ae60; color: white; border: none; padding: 12px 24px; border-radius: 25px; cursor: pointer; font-weight: bold; box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3); transition: all 0.3s ease;">
            Imprimer le Bulletin
        </button>
    </div>


    <div style="position: fixed; bottom: 20px; left: 20px; z-index: 1000;" class="no-print">
        <button onclick="window.history.back()" style="background: #f41616; color: white; border: none; padding: 12px 24px; border-radius: 25px; cursor: pointer; font-weight: bold; box-shadow: 0 4px 15px rgba(174, 39, 55, 0.3); transition: all 0.3s ease; width: 200px;">
            Retour
        </button>
    </div>
</body>
</html>
