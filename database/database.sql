CREATE DATABASE IF NOT EXISTS bibliouniv CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bibliouniv;

CREATE TABLE utilisateurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  prenom VARCHAR(100) NOT NULL,
  matricule VARCHAR(50) NOT NULL UNIQUE,
  groupe VARCHAR(30) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('etudiant', 'admin') DEFAULT 'etudiant',
  actif TINYINT(1) DEFAULT 1,
  date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE,
  description TEXT
);

CREATE TABLE livres (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(200) NOT NULL,
  auteur VARCHAR(150) NOT NULL,
  editeur VARCHAR(150),
  annee INT,
  isbn VARCHAR(30) UNIQUE,
  resume TEXT,
  couverture VARCHAR(255) DEFAULT 'default-book.png',
  nb_exemplaires INT NOT NULL DEFAULT 1,
  nb_disponibles INT NOT NULL DEFAULT 1,
  categorie_id INT,
  date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  livre_id INT NOT NULL,
  date_reservation DATETIME DEFAULT CURRENT_TIMESTAMP,
  statut ENUM('en_attente', 'validee', 'refusee', 'annulee') DEFAULT 'en_attente',
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE CASCADE
);

CREATE TABLE emprunts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  utilisateur_id INT NOT NULL,
  livre_id INT NOT NULL,
  date_emprunt DATE NOT NULL,
  date_retour_prevue DATE NOT NULL,
  date_retour_effective DATE DEFAULT NULL,
  statut ENUM('en_cours', 'rendu', 'en_retard') DEFAULT 'en_cours',
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
  FOREIGN KEY (livre_id) REFERENCES livres(id) ON DELETE CASCADE
);

CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL,
  sujet VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  date_envoi DATETIME DEFAULT CURRENT_TIMESTAMP,
  lu TINYINT(1) DEFAULT 0
);

-- Comptes de test (1 admin + 5 etudiants)
INSERT INTO utilisateurs (nom, prenom, matricule, groupe, email, mot_de_passe, role) VALUES
('Admin', 'Biblio', 'ADM001', 'ADMIN', 'admin@univ.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Benali', 'Amina', '20240001', 'G1', 'amina@univ.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'etudiant'),
('Khelifi', 'Yacine', '20240002', 'G1', 'yacine@univ.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'etudiant'),
('Mansouri', 'Sara', '20240003', 'G2', 'sara@univ.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'etudiant'),
('Hadj', 'Karim', '20240004', 'G2', 'karim@univ.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'etudiant'),
('Boudiaf', 'Lina', '20240005', 'G3', 'lina@univ.dz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'etudiant');

-- 5 categories
INSERT INTO categories (nom, description) VALUES
('Informatique', 'Algorithmique, programmation, bases de donnees et reseaux'),
('Mathematiques', 'Analyse, algebre, probabilites et statistiques'),
('Physique', 'Mecanique, electromagnetisme et thermodynamique'),
('Economie', 'Gestion, finance et economie generale'),
('Litterature', 'Romans, essais et ouvrages culturels');

-- 20 livres
INSERT INTO livres (titre, auteur, editeur, annee, isbn, resume, nb_exemplaires, nb_disponibles, categorie_id) VALUES
('Introduction aux algorithmes', 'Cormen', 'Dunod', 2020, '978-210000001', 'Reference en algorithmique.', 3, 2, 1),
('PHP et MySQL modernes', 'Martin', 'Eyrolles', 2023, '978-210000002', 'Developpement web cote serveur.', 2, 2, 1),
('JavaScript avance', 'Flanagan', 'OReilly', 2022, '978-210000003', 'DOM, AJAX et API modernes.', 2, 1, 1),
('Reseaux informatiques', 'Tanenbaum', 'Pearson', 2021, '978-210000004', 'Modeles OSI et TCP/IP.', 4, 4, 1),
('Analyse mathematique 1', 'Monier', 'Dunod', 2019, '978-210000005', 'Suites, limites et integrales.', 3, 3, 2),
('Algebre lineaire', 'Grifone', 'Cepadues', 2018, '978-210000006', 'Espaces vectoriels et matrices.', 2, 2, 2),
('Probabilites et statistiques', 'Ross', 'Pearson', 2020, '978-210000007', 'Lois et tests statistiques.', 3, 2, 2),
('Mecanique du point', 'Perez', 'Dunod', 2019, '978-210000008', 'Cinematique et dynamique.', 2, 2, 3),
('Electromagnetisme', 'Pollack', 'De Boeck', 2018, '978-210000009', 'Champs electriques et magnetiques.', 2, 1, 3),
('Thermodynamique', 'Boles', 'McGraw', 2021, '978-210000010', 'Principes et cycles.', 2, 2, 3),
('Comptabilite generale', 'Grandguillot', 'Gualino', 2022, '978-210000011', 'Bilan et compte de resultat.', 3, 3, 4),
('Microeconomie', 'Varian', 'De Boeck', 2020, '978-210000012', 'Offre, demande et marches.', 2, 2, 4),
('Finance d entreprise', 'Brealey', 'Pearson', 2021, '978-210000013', 'Investissement et financement.', 2, 2, 4),
('L Etranger', 'Camus', 'Gallimard', 1942, '978-210000014', 'Roman classique.', 4, 4, 5),
('1984', 'Orwell', 'Gallimard', 1949, '978-210000015', 'Roman d anticipation.', 3, 2, 5),
('Bases de donnees relationnelles', 'Date', 'Vuibert', 2018, '978-210000016', 'Modelisation et SQL.', 3, 3, 1),
('Securite web', 'OWASP', 'Eyrolles', 2024, '978-210000017', 'XSS, CSRF et injections SQL.', 2, 2, 1),
('Optimisation numerique', 'Nocedal', 'Springer', 2017, '978-210000018', 'Methodes d optimisation.', 2, 2, 2),
('Optique geometrique', 'Sextant', 'Belin', 2019, '978-210000019', 'Lentilles et instruments.', 2, 2, 3),
('Histoire des idees', 'Foucault', 'Gallimard', 1975, '978-210000020', 'Essai critique.', 2, 2, 5);

-- Emprunts de test (dont au moins 2 en retard)
INSERT INTO emprunts (utilisateur_id, livre_id, date_emprunt, date_retour_prevue, statut) VALUES
(2, 1, '2026-11-20', '2026-12-04', 'en_retard'),
(3, 3, '2026-11-25', '2026-12-09', 'en_retard'),
(4, 7, '2026-12-18', '2027-01-01', 'en_cours');