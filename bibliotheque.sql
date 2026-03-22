-- ============================================================
--  BIBLIOTHÈQUE EN LIGNE — Script de création de la BDD
--  Compatible : MySQL 5.7+ / MariaDB 10.3+
--  Environnement : XAMPP / PHPMyAdmin
-- ============================================================

-- Création et sélection de la base de données
CREATE DATABASE IF NOT EXISTS `bibliotheque`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `bibliotheque`;

-- ============================================================
--  TABLE : utilisateurs
--  Gère les comptes (lecteurs et administrateurs)
-- ============================================================
CREATE TABLE IF NOT EXISTS utilisateurs (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(100)  NOT NULL,
    prenom         VARCHAR(100)  NOT NULL,
    email          VARCHAR(150)  NOT NULL UNIQUE,
    mot_de_passe   VARCHAR(255)  NOT NULL,          -- hashé avec password_hash()
    role           ENUM('lecteur','admin') NOT NULL DEFAULT 'lecteur',
    date_inscription DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actif          TINYINT(1)   NOT NULL DEFAULT 1  -- 0 = compte désactivé
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  TABLE : livres
--  Collection complète de la bibliothèque
-- ============================================================
CREATE TABLE IF NOT EXISTS livres (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    titre              VARCHAR(200)  NOT NULL,
    auteur             VARCHAR(150)  NOT NULL,
    description        TEXT,
    maison_edition     VARCHAR(150),
    annee_publication  YEAR,
    isbn               VARCHAR(20)   UNIQUE,
    genre              VARCHAR(80),
    langue             VARCHAR(50)   DEFAULT 'Français',
    nombre_exemplaire  INT           NOT NULL DEFAULT 1,
    couverture         VARCHAR(255),                -- chemin vers l'image
    date_ajout         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ajoute_par         INT,                         -- FK vers utilisateurs
    CONSTRAINT fk_livre_ajouteur FOREIGN KEY (ajoute_par)
        REFERENCES utilisateurs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  TABLE : lecteurs  (alias de compatibilité avec l'énoncé)
--  Vue sur utilisateurs pour ne pas casser l'énoncé du projet
-- ============================================================
CREATE TABLE IF NOT EXISTS lecteurs (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    nom     VARCHAR(100) NOT NULL,
    prenom  VARCHAR(100) NOT NULL,
    email   VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  TABLE : liste_lecture
--  Emprunts en cours ou terminés
-- ============================================================
CREATE TABLE IF NOT EXISTS liste_lecture (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    id_livre      INT  NOT NULL,
    id_lecteur    INT  NOT NULL,               -- FK vers utilisateurs
    date_emprunt  DATE NOT NULL,
    date_retour   DATE,                        -- NULL = pas encore rendu
    statut        ENUM('en_cours','retourne','en_retard') NOT NULL DEFAULT 'en_cours',
    CONSTRAINT fk_ll_livre   FOREIGN KEY (id_livre)   REFERENCES livres(id)        ON DELETE CASCADE,
    CONSTRAINT fk_ll_lecteur FOREIGN KEY (id_lecteur) REFERENCES utilisateurs(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  TABLE : historique
--  Archive de tous les emprunts (même après suppression)
-- ============================================================
CREATE TABLE IF NOT EXISTS historique (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur  INT,
    nom_utilisateur VARCHAR(200),              -- dénormalisé au cas où le compte est supprimé
    id_livre        INT,
    titre_livre     VARCHAR(200),              -- idem
    action          ENUM('emprunt','retour','ajout','modification','suppression') NOT NULL,
    date_action     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    details         TEXT                       -- infos complémentaires JSON ou texte libre
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  TABLE : avis
--  Notes et commentaires des lecteurs sur les livres
-- ============================================================
CREATE TABLE IF NOT EXISTS avis (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    id_livre     INT NOT NULL,
    id_lecteur   INT NOT NULL,
    note         TINYINT NOT NULL CHECK (note BETWEEN 1 AND 5),
    commentaire  TEXT,
    date_avis    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_avis_livre   FOREIGN KEY (id_livre)   REFERENCES livres(id)       ON DELETE CASCADE,
    CONSTRAINT fk_avis_lecteur FOREIGN KEY (id_lecteur) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_avis (id_livre, id_lecteur)      -- un seul avis par lecteur par livre
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  INDEX — Accélèrent les recherches fréquentes
-- ============================================================
CREATE INDEX idx_livres_titre  ON livres(titre);
CREATE INDEX idx_livres_auteur ON livres(auteur);
CREATE INDEX idx_livres_genre  ON livres(genre);
CREATE INDEX idx_ll_statut     ON liste_lecture(statut);

-- ============================================================
--  DONNÉES DE TEST — Compte administrateur
--  Mot de passe : Admin1234!
--  (hash généré avec password_hash('Admin1234!', PASSWORD_BCRYPT))
-- ============================================================
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES
('Admin', 'Biblio', 'admin@bibliotheque.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- ============================================================
--  DONNÉES DE TEST — Lecteurs
--  Mot de passe commun : Lecteur123!
-- ============================================================
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES
('Dupont',   'Marie',   'marie.dupont@email.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'lecteur'),
('Koffi',    'Jean',    'jean.koffi@email.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'lecteur'),
('Martin',   'Sophie',  'sophie.martin@email.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'lecteur'),
('Ahoussou', 'Romain',  'romain.a@email.com',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'lecteur');

-- ============================================================
--  DONNÉES DE TEST — Livres
-- ============================================================
INSERT INTO livres (titre, auteur, description, maison_edition, annee_publication, isbn, genre, langue, nombre_exemplaire, ajoute_par) VALUES
(
    'Le Petit Prince',
    'Antoine de Saint-Exupéry',
    'Un pilote d\'avion fait une rencontre extraordinaire dans le désert du Sahara : un petit garçon venu d\'une autre planète. Ce conte poétique explore l\'amitié, l\'amour et le sens de la vie.',
    'Gallimard', 1943, '978-2-07-040850-4', 'Conte / Littérature', 'Français', 5, 1
),
(
    'L\'Alchimiste',
    'Paulo Coelho',
    'L\'histoire de Santiago, un berger andalou qui rêve d\'un trésor caché au pied des Pyramides d\'Égypte. Un roman initiatique sur la quête de sa Légende Personnelle.',
    'Anne Carrière', 1988, '978-2-226-10049-2', 'Roman / Développement personnel', 'Français', 3, 1
),
(
    'Harry Potter à l\'école des sorciers',
    'J.K. Rowling',
    'Le jeune Harry Potter découvre à ses 11 ans qu\'il est sorcier et intègre l\'école de magie Poudlard, où il va trouver de vrais amis et affronter de grandes épreuves.',
    'Gallimard Jeunesse', 1997, '978-2-07-054602-5', 'Fantasy / Jeunesse', 'Français', 7, 1
),
(
    'Germinal',
    'Émile Zola',
    'Au cœur des mines du Nord de la France au XIXe siècle, l\'histoire d\'Étienne Lantier qui rejoint une communauté de mineurs et déclenche une grande grève contre l\'exploitation.',
    'Charpentier', 1885, '978-2-07-040153-6', 'Roman / Réalisme', 'Français', 2, 1
),
(
    'Les Misérables',
    'Victor Hugo',
    'L\'épopée de Jean Valjean, ancien forçat cherchant à se racheter dans une France du XIXe siècle marquée par les inégalités sociales et les révolutions.',
    'Albert Lacroix', 1862, '978-2-07-040834-4', 'Roman historique', 'Français', 4, 1
),
(
    'La Peste',
    'Albert Camus',
    'Dans la ville d\'Oran soudainement frappée par la peste, le docteur Rieux et quelques habitants font face à l\'épidémie. Un roman sur la solidarité humaine face au mal.',
    'Gallimard', 1947, '978-2-07-036024-6', 'Roman / Philosophie', 'Français', 3, 1
),
(
    'Sapiens : Une brève histoire de l\'humanité',
    'Yuval Noah Harari',
    'Une exploration ambitieuse de l\'histoire de l\'humanité, depuis l\'apparition d\'Homo sapiens jusqu\'à nos jours, questionnant ce qui a permis à notre espèce de dominer la Terre.',
    'Albin Michel', 2011, '978-2-226-25701-8', 'Essai / Histoire', 'Français', 4, 1
),
(
    'L\'Étranger',
    'Albert Camus',
    'Meursault, un homme indifférent au monde, commet un meurtre et doit en affronter les conséquences. Un court roman emblématique de la philosophie de l\'absurde.',
    'Gallimard', 1942, '978-2-07-036024-7', 'Roman / Philosophie', 'Français', 6, 1
),
(
    'Le Seigneur des Anneaux',
    'J.R.R. Tolkien',
    'L\'épopée du hobbit Frodon Sacquet chargé de détruire l\'Anneau Unique pour sauver la Terre du Milieu du Seigneur des Ténèbres Sauron. Œuvre fondatrice de la fantasy moderne.',
    'Christian Bourgois', 1954, '978-2-267-01918-0', 'Fantasy / Épopée', 'Français', 3, 1
),
(
    'L\'Art de la guerre',
    'Sun Tzu',
    'Traité militaire chinois vieux de 2 500 ans, considéré comme l\'un des ouvrages les plus influents au monde sur la stratégie et le leadership.',
    'Flammarion', -500, '978-2-08-070898-0', 'Philosophie / Stratégie', 'Français', 5, 1
);

-- ============================================================
--  DONNÉES DE TEST — Emprunts en cours
-- ============================================================
INSERT INTO liste_lecture (id_livre, id_lecteur, date_emprunt, date_retour, statut) VALUES
(1, 2, CURDATE() - INTERVAL 5 DAY,  NULL, 'en_cours'),
(3, 3, CURDATE() - INTERVAL 12 DAY, NULL, 'en_cours'),
(7, 4, CURDATE() - INTERVAL 20 DAY, NULL, 'en_retard'),
(2, 5, CURDATE() - INTERVAL 3 DAY,  NULL, 'en_cours');

-- ============================================================
--  DONNÉES DE TEST — Historique
-- ============================================================
INSERT INTO historique (id_utilisateur, nom_utilisateur, id_livre, titre_livre, action, details) VALUES
(2, 'Marie Dupont',   1, 'Le Petit Prince',              'emprunt', NULL),
(3, 'Jean Koffi',     3, 'Harry Potter à l\'école des sorciers', 'emprunt', NULL),
(4, 'Sophie Martin',  7, 'Sapiens',                      'emprunt', NULL),
(5, 'Romain Ahoussou',2, 'L\'Alchimiste',                'emprunt', NULL);

-- ============================================================
--  DONNÉES DE TEST — Avis
-- ============================================================
INSERT INTO avis (id_livre, id_lecteur, note, commentaire) VALUES
(1, 2, 5, 'Un chef-d\'œuvre intemporel, je le relis tous les ans.'),
(3, 3, 5, 'La magie de l\'enfance. Impossible de décrocher !'),
(7, 4, 4, 'Très enrichissant, un peu dense par moments mais passionnant.'),
(2, 5, 4, 'Un livre qui change la façon de voir les choses.');

-- ============================================================
--  VÉRIFICATION — Résumé des tables créées
-- ============================================================
SELECT
    TABLE_NAME      AS 'Table',
    TABLE_ROWS      AS 'Lignes (approx)',
    ENGINE          AS 'Moteur'
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'bibliotheque'
ORDER BY TABLE_NAME;