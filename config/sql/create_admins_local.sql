-- -------------------------------
-- CREATION DE LA BASE DE DONNEES
-- -------------------------------
CREATE DATABASE IF NOT EXISTS Gestion_Academique;
USE gestion_academique;

-- -------------------------------
-- CREATION DE LA TABLE utilisateur
-- -------------------------------
CREATE TABLE utilisateur (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('ADMIN','ENSEIGNANT','ETUDIANT') NOT NULL
) ENGINE=InnoDB;

-- -------------------------------
-- CREATION DE LA TABLE administrateur
-- -------------------------------
CREATE TABLE administrateur (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    telephone VARCHAR(20),
    email VARCHAR(100) UNIQUE NOT NULL,
    id_user INT UNIQUE,
    FOREIGN KEY (id_user) REFERENCES utilisateur(id_user)
) ENGINE=InnoDB;

-- -------------------------------
-- CREATION DE LA TABLE filiere
-- -------------------------------
CREATE TABLE filiere (
    id_filiere INT AUTO_INCREMENT PRIMARY KEY,
    nom_filiere VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- -------------------------------
-- CREATION DE LA TABLE classe
-- -------------------------------
CREATE TABLE classe (
    id_classe INT AUTO_INCREMENT PRIMARY KEY,
    nom_classe VARCHAR(100) NOT NULL,
    etage INT,
    effectif INT,
    id_filiere INT,
    id_admin INT,
    FOREIGN KEY (id_filiere) REFERENCES filiere(id_filiere),
    FOREIGN KEY (id_admin) REFERENCES administrateur(id_admin)
) ENGINE=InnoDB;

-- -------------------------------
-- CREATION DE LA TABLE etudiant
-- -------------------------------
CREATE TABLE etudiant (
    matricule VARCHAR(20) PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    adresse VARCHAR(100),
    date_de_naissance DATE,
    niveau VARCHAR(50),
    id_classe INT,
    id_user INT UNIQUE,
    FOREIGN KEY (id_classe) REFERENCES classe(id_classe),
    FOREIGN KEY (id_user) REFERENCES utilisateur(id_user)
) ENGINE=InnoDB;

-- -------------------------------
-- CREATION DE LA TABLE enseignant
-- -------------------------------
CREATE TABLE enseignant (
    id_enseignant VARCHAR(20) PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    adresse VARCHAR(100),
    telephone VARCHAR(20),
    email VARCHAR(100) UNIQUE NOT NULL,
    date_de_naissance DATE,
    grade VARCHAR(50),
    salaire DECIMAL(10,2),
    id_user INT UNIQUE,
    FOREIGN KEY (id_user) REFERENCES utilisateur(id_user)
) ENGINE=InnoDB;

-- -------------------------------
-- CREATION DE LA TABLE matiere
-- -------------------------------
CREATE TABLE matiere (
    id_matiere INT AUTO_INCREMENT PRIMARY KEY,
    nom_matiere VARCHAR(100) NOT NULL,
    coefficient INT NOT NULL,
    filiere INT,
    annee INT CHECK (annee BETWEEN 1 AND 3),
    FOREIGN KEY (filiere) REFERENCES filiere(id_filiere)
) ENGINE=InnoDB;

-- -------------------------------
-- CREATION DE LA TABLE note
-- -------------------------------
CREATE TABLE note (
    id_note INT AUTO_INCREMENT PRIMARY KEY,
    note FLOAT CHECK (note BETWEEN 0 AND 20),
    semestre INT CHECK (semestre BETWEEN 1 AND 6),
    matricule VARCHAR(20),
    FOREIGN KEY (matricule) REFERENCES etudiant(matricule)
) ENGINE=InnoDB;

-- -------------------------------
-- AJOUT DES COLONNES SUPPLEMENTAIRES POUR NOTE
-- -------------------------------
ALTER TABLE note
  ADD COLUMN id_matiere INT NULL AFTER id_note,
  ADD COLUMN type ENUM('DS','EXAM','CC') NOT NULL DEFAULT 'DS' AFTER note,
  ADD COLUMN created_by INT NULL AFTER type,
  ADD COLUMN validated TINYINT(1) NOT NULL DEFAULT 0 AFTER created_by,
  ADD COLUMN validated_by INT NULL AFTER validated,
  ADD COLUMN validated_at DATETIME NULL AFTER validated_by,
  ADD COLUMN commentaire TEXT NULL AFTER validated_at,
  ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER commentaire,
  ADD CONSTRAINT fk_note_matiere FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere) ON DELETE SET NULL;

-- -------------------------------
-- INDEXES UTILES POUR NOTE
-- -------------------------------
CREATE INDEX IF NOT EXISTS idx_note_matricule ON note (matricule);
CREATE INDEX IF NOT EXISTS idx_note_validated ON note (validated);

-- -------------------------------
-- CREATION DE LA TABLE classe_matiere
-- -------------------------------
CREATE TABLE classe_matiere (
    id_classe INT,
    id_matiere INT,
    annee INT,
    PRIMARY KEY (id_classe, id_matiere, annee),
    FOREIGN KEY (id_classe) REFERENCES classe(id_classe),
    FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere)
);

-- -------------------------------
-- CREATION DE LA TABLE emploi_du_temps
-- -------------------------------
CREATE TABLE IF NOT EXISTS emploi_du_temps (
  id_edt INT AUTO_INCREMENT PRIMARY KEY,
  id_enseignant VARCHAR(20) NULL,
  id_classe INT NULL,
  id_matiere INT NOT NULL,
  jour ENUM('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche') NOT NULL,
  debut TIME NOT NULL,
  fin TIME NOT NULL,
  salle VARCHAR(50) DEFAULT NULL,
  created_by INT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_classe) REFERENCES classe(id_classe) ON DELETE SET NULL,
  FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------
-- CREATION DE LA TABLE reclamation
-- -------------------------------
CREATE TABLE IF NOT EXISTS reclamation (
  id_reclamation INT AUTO_INCREMENT PRIMARY KEY,
  id_note INT NULL,
  matricule VARCHAR(20) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('OUVERT','TRAITE','REFUSE') NOT NULL DEFAULT 'OUVERT',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_note) REFERENCES note(id_note) ON DELETE SET NULL,
  FOREIGN KEY (matricule) REFERENCES etudiant(matricule) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------
-- CREATION DE L'UTILISATEUR ADMIN MYSQL
-- -------------------------------
CREATE USER 'admin'@'localhost' IDENTIFIED BY 'MotDePasseAdmin123';
GRANT ALL PRIVILEGES ON gestion_academique.* TO 'admin'@'localhost';
FLUSH PRIVILEGES;

-- -------------------------------
-- MISES A JOUR DES ENSEIGNANTS
-- -------------------------------
UPDATE enseignant SET id_user = 36 WHERE id_enseignant = 'ENS1001';
UPDATE enseignant SET id_user = 37 WHERE id_enseignant = 'ENS1002';
UPDATE enseignant SET id_user = 38 WHERE id_enseignant = 'ENS1003';
UPDATE enseignant SET id_user = 39 WHERE id_enseignant = 'ENS1004';
UPDATE enseignant SET id_user = 40 WHERE id_enseignant = 'ENS1005';
UPDATE enseignant SET id_user = 41 WHERE id_enseignant = 'ENS1006';
UPDATE enseignant SET id_user = 42 WHERE id_enseignant = 'ENS1007';
UPDATE enseignant SET id_user = 43 WHERE id_enseignant = 'ENS1008';
UPDATE enseignant SET id_user = 44 WHERE id_enseignant = 'ENS1009';
UPDATE enseignant SET id_user = 45 WHERE id_enseignant = 'ENS1010';
UPDATE enseignant SET id_user = 46 WHERE id_enseignant = 'ENS1011';

UPDATE enseignant SET id_user = 36 WHERE email = 'moussa.diop@educonnect.sn';
UPDATE enseignant SET id_user = 37 WHERE email = 'amina.fall@educonnect.sn';
UPDATE enseignant SET id_user = 38 WHERE email = 'kane.sow@educonnect.sn';
UPDATE enseignant SET id_user = 39 WHERE email = 'fatou.ndiaye@educonnect.sn';
UPDATE enseignant SET id_user = 40 WHERE email = 'ousmane.sarr@educonnect.sn';
UPDATE enseignant SET id_user = 41 WHERE email = 'mariama.ba@educonnect.sn';
UPDATE enseignant SET id_user = 42 WHERE email = 'cheikh.sy@educonnect.sn';
UPDATE enseignant SET id_user = 43 WHERE email = 'awa.diop@educonnect.sn';
UPDATE enseignant SET id_user = 44 WHERE email = 'ibrahima.diallo@educonnect.sn';
UPDATE enseignant SET id_user = 45 WHERE email = 'rokhaya.kane@educonnect.sn';
UPDATE enseignant SET id_user = 46 WHERE email = 'mamadou.sarr@educonnect.sn';

-- -------------------------------
-- INSERTIONS UTILISATEURS
-- -------------------------------
INSERT INTO utilisateur (username, mot_de_passe, role) VALUES
('sidaty', SHA2('Le19juin2022@',256), 'ADMIN'),
('adama', SHA2('Adamadiallo@2006',256), 'ADMIN'),
('seynabou', SHA2('Nezuko@2',256), 'ADMIN'),
('riradjim', SHA2('Dannie1234',256), 'ADMIN'),
('abdourahmane', SHA2('Abdourahmane24',256), 'ADMIN'),
('seynabou.diallo', SHA2('Passer@123',256), 'ETUDIANT'),
('abdou.cisse', SHA2('Etudiant@456',256), 'ETUDIANT'),
('amadou.ndiaye', SHA2('Ndiaye@789',256), 'ETUDIANT'),
('khady.sow', SHA2('Khady@321',256), 'ETUDIANT'),
('oumar.fall', SHA2('Oumar@123',256), 'ETUDIANT'),
('seydou.diop', SHA2('Seydou@456',256), 'ETUDIANT'),
('rokhaya.kane', SHA2('Rokhaya@789',256), 'ETUDIANT'),
('moussa.sarr', SHA2('Moussa@321',256), 'ETUDIANT'),
('awa.ba', SHA2('Awa@123',256), 'ETUDIANT'),
('cheikh.sy', SHA2('Cheikh@456',256), 'ETUDIANT'),
('ismaila.deme', SHA2('Ismaila@123',256), 'ETUDIANT'),
('mbacke.diop', SHA2('Mbacke@456',256), 'ETUDIANT'),
('fatima.kane', SHA2('Fatima@789',256), 'ETUDIANT'),
('aliou.sarr', SHA2('Aliou@321',256), 'ETUDIANT'),
('saliou.ba', SHA2('Saliou@123',256), 'ETUDIANT'),
('idrissa.sy', SHA2('Idrissa@456',256), 'ETUDIANT'),
('aminata.faye', SHA2('Aminata@789',256), 'ETUDIANT'),
('ibrahima.mbengue', SHA2('Ibrahima@321',256), 'ETUDIANT'),
('salif.diop', SHA2('Salif@123',256), 'ETUDIANT'),
('aissatou.kane', SHA2('Aissatou@456',256), 'ETUDIANT'),
('adama.ba', SHA2('Adama@789',256), 'ETUDIANT'),
('cheikh.niass', SHA2('Cheikh3@123',256), 'ETUDIANT'),
('sokhna.faye', SHA2('Sokhna@456',256), 'ETUDIANT'),
('ibrahima.ndao3', SHA2('Ibrahima3@789',256), 'ETUDIANT'),
('mamadou.gueye', SHA2('Mamadou@123',256), 'ETUDIANT'),
('mamadou.fall', SHA2('Mamadou2@456',256), 'ETUDIANT'),
('fatoumata.diop', SHA2('Fatoumata@789',256), 'ETUDIANT'),
('mamadou.sarr', SHA2('Mamadou3@123',256), 'ETUDIANT'),
('fatou.diedhiou', SHA2('Fatou@456',256), 'ETUDIANT'),
('bintou.diedhiou', SHA2('Bintou@789',256), 'ETUDIANT'),
('Mr.moussa', SHA2('Prof@123',256), 'ENSEIGNANT'),
('Mme.amina', SHA2('Prof@456',256), 'ENSEIGNANT'),
('Mr.kane', SHA2('Prof@789',256), 'ENSEIGNANT'),
('Mme.fatou', SHA2('Prof@321',256), 'ENSEIGNANT'),
('Mr.ousmane', SHA2('Prof@654',256), 'ENSEIGNANT'),
('Mme.mariama', SHA2('Prof@987',256), 'ENSEIGNANT'),
('Mr.cheikh', SHA2('Prof@147',256), 'ENSEIGNANT'),
('Mme.awa', SHA2('Prof@258',256), 'ENSEIGNANT'),
('Mr.ibrahima', SHA2('Prof@369',256), 'ENSEIGNANT'),
('Mme.rokhaya', SHA2('Prof@159',256), 'ENSEIGNANT'),
('Mr.sarr', SHA2('Prof@753',256), 'ENSEIGNANT');

-- -------------------------------
-- INSERTIONS ADMINISTRATEURS
-- -------------------------------
INSERT INTO administrateur (prenom, nom, telephone, email, id_user) VALUES
('Sidaty','Diedhiou','773670562','sidaty@educonnect.sn',1),
('Adama','Diallo','776625344','adamadiallo@educonnect.sn',2),
('Seynabou','Cissé','771219188','seynaboucisse@educonnect.sn',3),
('Dannodje Gloria','Riradjim','776192263','riradjim@educonnect.sn',4),
('Abdourahmane','Cissé','772981955','abdourahmane@educonnect.sn',5);

-- -------------------------------
-- INSERTIONS FILIERES
-- -------------------------------
INSERT INTO filiere (nom_filiere) VALUES
('Informatique'),
('Gestion');

-- -------------------------------
-- INSERTIONS CLASSES
-- -------------------------------
INSERT INTO classe (nom_classe, etage, effectif, id_filiere, id_admin) VALUES
('Licence 1 Informatique A',1,40,1,1),
('Licence 1 Informatique B',1,40,1,1),
('Licence 1 Gestion A',1,45,2,2),
('Licence 1 Gestion B',1,45,2,2),
('Licence 2 Informatique A',2,35,1,3),
('Licence 2 Informatique B',2,35,1,3),
('Licence 2 Gestion A',2,40,2,4),
('Licence 2 Gestion B',2,40,2,4),
('Licence 3 Informatique A',3,30,1,5),
('Licence 3 Informatique B',3,30,1,5),
('Licence 3 Gestion A',3,35,2,1),
('Licence 3 Gestion B',3,35,2,1);

-- -------------------------------
-- INSERTIONS ETUDIANTS
-- -------------------------------
INSERT INTO etudiant (matricule, nom, prenom, email, adresse, date_de_naissance, niveau, id_classe, id_user) VALUES
('ETU1001','Diallo','Seynabou','seynabou.diallo@educonnect.sn','Dakar','2002-05-14','Licence 1',1,6),
('ETU2001','Deme','Ismaila','ismaila.deme@educonnect.sn','Kolda','2001-06-08','Licence 2',5,16),
('ETU3001','Ba','Adama','adama.ba@educonnect.sn','Dakar','2000-12-02','Licence 3',9,26);

-- -------------------------------
-- INSERTIONS ENSEIGNANTS
-- -------------------------------
INSERT INTO enseignant (id_enseignant, prenom, nom, telephone, email, id_user) VALUES
('ENS1001','Moussa','Diop','771234567','moussa.diop@educonnect.sn',10),
('ENS1002','Amina','Fall','772345678','amina.fall@educonnect.sn',11),
('ENS1003','Kane','Sow','773456789','kane.sow@educonnect.sn',12),
('ENS1004','Fatou','Ndiaye','774567890','fatou.ndiaye@educonnect.sn',13),
('ENS1005','Ousmane','Sarr','775678901','ousmane.sarr@educonnect.sn',14),
('ENS1006','Mariama','Ba','776789012','mariama.ba@educonnect.sn',15),
('ENS1007','Cheikh','Sy','777890123','cheikh.sy@educonnect.sn',16),
('ENS1008','Awa','Diop','778901234','awa.diop@educonnect.sn',17),
('ENS1009','Ibrahima','Diallo','779012345','ibrahima.diallo@educonnect.sn',18),
('ENS1010','Rokhaya','Kane','770123456','rokhaya.kane@educonnect.sn',19),
('ENS1011','Sarr','Mamadou','771234890','sarr.mamadou@educonnect.sn',20);

-- -------------------------------
-- INSERTIONS MATIERES
-- -------------------------------
INSERT INTO matiere (nom_matiere, coefficient, filiere, annee) VALUES
('Mathematiques',5,1,1),
('Algorithmique',4,1,1),
('Base de Donnees',4,1,2),
('Reseaux',3,1,2),
('Gestion Financiere',5,2,1),
('Comptabilite',4,2,1),
('Marketing',3,2,2),
('Economie',4,2,2);

-- -------------------------------
-- INSERTIONS AUTOMATIQUES CLASSE_MATIERE
-- -------------------------------
INSERT INTO classe_matiere (id_classe, id_matiere, annee)
SELECT c.id_classe, m.id_matiere, m.annee
FROM classe c
JOIN matiere m ON m.filiere = c.id_filiere
WHERE c.id_filiere = 1
  AND (
       (c.nom_classe LIKE 'Licence 1%' AND m.annee = 1)
    OR (c.nom_classe LIKE 'Licence 2%' AND m.annee = 2)
    OR (c.nom_classe LIKE 'Licence 3%' AND m.annee = 3)
  );


-- -------------------------------
-- MISES A JOUR DES NOTES AVEC ID_MATIERE
-- -------------------------------
UPDATE note n
JOIN etudiant e ON n.matricule = e.matricule
JOIN classe c ON e.id_classe = c.id_classe
JOIN matiere m ON m.filiere = c.id_filiere
SET n.id_matiere = (
    SELECT id_matiere 
    FROM matiere 
    WHERE filiere = c.id_filiere 
      AND annee = CASE 
                    WHEN n.semestre IN (1,2) THEN 1
                    WHEN n.semestre IN (3,4) THEN 2
                    WHEN n.semestre IN (5,6) THEN 3
                  END
    ORDER BY id_matiere ASC
    LIMIT 1
)
WHERE n.id_matiere IS NULL;

-- -------------------------------
-- PROCEDURE REMPLIR NOTES
-- -------------------------------
DELIMITER $$

DROP PROCEDURE IF EXISTS remplir_notes$$

CREATE PROCEDURE remplir_notes()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE etu_id VARCHAR(20);

    DECLARE cur1 CURSOR FOR SELECT matricule FROM etudiant;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

    OPEN cur1;

    read_loop: LOOP
        FETCH cur1 INTO etu_id;
        IF done THEN
            LEAVE read_loop;
        END IF;

        INSERT INTO note (note, semestre, matricule) VALUES
        (ROUND(10 + (RAND() * 10),1), 1, etu_id),
        (ROUND(10 + (RAND() * 10),1), 2, etu_id),
        (ROUND(10 + (RAND() * 10),1), 3, etu_id),
        (ROUND(10 + (RAND() * 10),1), 4, etu_id),
        (ROUND(10 + (RAND() * 10),1), 5, etu_id);
    END LOOP;

    CLOSE cur1;
END$$;

DELIMITER ;

-- -------------------------------
-- SELECTIONS DE VERIFICATION
-- -------------------------------
SELECT id_user, username, role 
FROM utilisateur 
WHERE role = 'ENSEIGNANT';

SELECT 
    classe.id_classe,
    classe.nom_classe,
    filiere.nom_filiere
FROM classe
JOIN filiere ON classe.id_filiere = filiere.id_filiere;

SELECT n.id_note, n.note, n.semestre, n.id_matiere, m.nom_matiere, e.nom AS etu_nom, e.prenom AS etu_prenom
FROM note n
LEFT JOIN matiere m ON n.id_matiere = m.id_matiere
LEFT JOIN etudiant e ON n.matricule = e.matricule
ORDER BY n.id_note;

SELECT u.id_user, u.username, u.role, e.id_user
FROM utilisateur u
LEFT JOIN enseignant e ON e.id_user = u.id_user
WHERE u.role = 'ENSEIGNANT';

UPDATE enseignant e
JOIN utilisateur u ON u.username = e.email
SET e.id_user = u.id_user
WHERE e.id_user IS NULL;

SELECT * FROM enseignant;
SELECT * FROM utilisateur WHERE role='ENSEIGNANT';


-- -------------------------------
-- AJOUT DES MATIERES SUPPLEMENTAIRES INFORMATIQUE
-- -------------------------------

-- Licence 1 Informatique (11 matières au total)
INSERT INTO matiere (nom_matiere, coefficient, filiere, annee) VALUES
('Introduction à l’informatique',3,1,1),
('Programmation en C',3,1,1),
('Programmation en Python',3,1,1),
('Structures de données',3,1,1),
('Bases de Donnees (initiation)',2,1,1),
('Architecture des ordinateurs',3,1,1),
('Systèmes d’exploitation (intro)',3,1,1),
('Réseaux informatiques (basique)',2,1,1),
('Développement web (HTML/CSS/JS)',3,1,1);

-- Licence 2 Informatique (12 matières au total)
INSERT INTO matiere (nom_matiere, coefficient, filiere, annee) VALUES
('Algorithmique avancée',4,1,2),
('Programmation orientée objet',4,1,2),
('Structures de données avancées',3,1,2),
('Systèmes d’exploitation avancé',3,1,2),
('Génie logiciel',3,1,2),
('Sécurité informatique (intro)',2,1,2),
('Programmation web avancée',3,1,2),
('Administration des bases de données',3,1,2),
('Intelligence artificielle (initiation)',3,1,2),
('Gestion de projet informatique',2,1,2);

-- Licence 3 Informatique (11 matières au total)
INSERT INTO matiere (nom_matiere, coefficient, filiere, annee) VALUES
('Intelligence artificielle (avancé)',4,1,3),
('Sécurité informatique (avancé)',3,1,3),
('Cloud computing',3,1,3),
('DevOps (bases)',2,1,3),
('Big Data (initiation)',3,1,3),
('Programmation mobile',3,1,3),
('Projet de fin d’études (PFE)',4,1,3),
('Réseaux avancés',3,1,3),
('Architecture des systèmes distribués',3,1,3),
('Algorithmique appliquée',3,1,3),
('Gestion de projet avancée',2,1,3);

-- -------------------------------
-- LIAISON AUTOMATIQUE DES NOUVELLES MATIERES AUX CLASSES INFORMATIQUE
-- -------------------------------
INSERT INTO classe_matiere (id_classe, id_matiere, annee)
SELECT c.id_classe, m.id_matiere, m.annee
FROM classe c
JOIN matiere m ON m.filiere = c.id_filiere
WHERE c.id_filiere = 1  -- 1 = Informatique
  AND (
       (c.nom_classe LIKE 'Licence 1%' AND m.annee = 1) OR
       (c.nom_classe LIKE 'Licence 2%' AND m.annee = 2) OR
       (c.nom_classe LIKE 'Licence 3%' AND m.annee = 3)
      );

use gestion_academique;


DELETE FROM classe_matiere;
UPDATE note SET id_matiere = NULL;
DELETE FROM matiere WHERE filiere = 1;
DELETE FROM matiere;
DELETE FROM note;




