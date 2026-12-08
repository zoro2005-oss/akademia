-- =====================================================================
-- Akademia — Base de données de gestion des centres de formation
-- Fichier de création complet (schéma + jeu de démonstration)
-- Moteur : MySQL 8 / MariaDB 10.4+
-- Encodage : utf8mb4
-- =====================================================================

CREATE DATABASE IF NOT EXISTS akademie
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE akademie;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS documents;
DROP TABLE IF EXISTS modeles_documents;
DROP TABLE IF EXISTS stages;
DROP TABLE IF EXISTS evaluations;
DROP TABLE IF EXISTS presences;
DROP TABLE IF EXISTS paiements;
DROP TABLE IF EXISTS inscriptions;
DROP TABLE IF EXISTS entreprises;
DROP TABLE IF EXISTS apprenants;
DROP TABLE IF EXISTS sessions;
DROP TABLE IF EXISTS formations;
DROP TABLE IF EXISTS filieres;
DROP TABLE IF EXISTS utilisateurs;
DROP TABLE IF EXISTS abonnements;
DROP TABLE IF EXISTS formules_abonnement;
DROP TABLE IF EXISTS centres;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- 1. CENTRES DE FORMATION (locataires de la plateforme)
-- =====================================================================
CREATE TABLE centres (
    id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom                    VARCHAR(150) NOT NULL,
    numero_agrement        VARCHAR(100) NULL,
    email                  VARCHAR(150) NOT NULL,
    telephone              VARCHAR(30) NULL,
    ville                  VARCHAR(100) NULL,
    pays                   VARCHAR(100) NOT NULL DEFAULT 'Sénégal',
    adresse                VARCHAR(255) NULL,
    site_web               VARCHAR(150) NULL,
    logo                   VARCHAR(255) NULL,
    couleur_principale     VARCHAR(20) NOT NULL DEFAULT '#004643',
    couleur_secondaire     VARCHAR(20) NOT NULL DEFAULT '#fafafa',
    statut                 ENUM('actif', 'suspendu', 'essai') NOT NULL DEFAULT 'essai',
    cree_le                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    mis_a_jour_le          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_centres_email (email)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Centres de formation inscrits sur la plateforme';

-- =====================================================================
-- 2. FORMULES ET ABONNEMENTS
-- =====================================================================
CREATE TABLE formules_abonnement (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom            VARCHAR(100) NOT NULL,
    description    TEXT NULL,
    prix_mensuel   INT UNSIGNED NOT NULL DEFAULT 0,
    prix_annuel    INT UNSIGNED NOT NULL DEFAULT 0,
    actif          TINYINT(1) NOT NULL DEFAULT 1,
    cree_le        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_formules_nom (nom)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Formules d''abonnement proposées aux centres';

CREATE TABLE abonnements (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    centre_id      INT UNSIGNED NOT NULL,
    formule_id     INT UNSIGNED NOT NULL,
    cycle          ENUM('mensuel', 'annuel') NOT NULL DEFAULT 'mensuel',
    montant        INT UNSIGNED NOT NULL DEFAULT 0,
    date_debut     DATE NOT NULL,
    date_fin       DATE NULL,
    statut         ENUM('actif', 'expire', 'suspendu') NOT NULL DEFAULT 'actif',
    cree_le        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_abonnements_centre (centre_id),
    KEY idx_abonnements_formule (formule_id),
    CONSTRAINT fk_abonnements_centre
        FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE CASCADE,
    CONSTRAINT fk_abonnements_formule
        FOREIGN KEY (formule_id) REFERENCES formules_abonnement (id) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Abonnements souscrits par les centres';

-- =====================================================================
-- 3. UTILISATEURS (administration, direction, formateurs)
--    Un formateur est un utilisateur ayant une spécialité.
-- =====================================================================
CREATE TABLE utilisateurs (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    centre_id           INT UNSIGNED NULL,
    nom                 VARCHAR(100) NOT NULL,
    prenom              VARCHAR(100) NOT NULL,
    email               VARCHAR(150) NOT NULL,
    mot_de_passe        VARCHAR(255) NOT NULL,
    role                ENUM('super_admin', 'administrateur', 'formateur') NOT NULL DEFAULT 'formateur',
    specialite          VARCHAR(150) NULL,
    telephone           VARCHAR(30) NULL,
    statut              ENUM('actif', 'inactif', 'en_attente') NOT NULL DEFAULT 'actif',
    derniere_connexion  DATETIME NULL,
    cree_le             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_utilisateurs_email (email),
    KEY idx_utilisateurs_centre (centre_id),
    KEY idx_utilisateurs_role (role),
    CONSTRAINT fk_utilisateurs_centre
        FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Comptes utilisateurs de la plateforme et des centres';

-- =====================================================================
-- 4. PÉDAGOGIE : FILIÈRES, FORMATIONS, SESSIONS
-- =====================================================================
CREATE TABLE filieres (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    centre_id   INT UNSIGNED NOT NULL,
    nom         VARCHAR(150) NOT NULL,
    statut      ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    cree_le     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_filieres_centre (centre_id),
    CONSTRAINT fk_filieres_centre
        FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Filières de formation d''un centre';

CREATE TABLE formations (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    centre_id    INT UNSIGNED NOT NULL,
    filiere_id   INT UNSIGNED NOT NULL,
    nom          VARCHAR(150) NOT NULL,
    duree_mois   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    frais        INT UNSIGNED NOT NULL DEFAULT 0,
    statut       ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    cree_le      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_formations_centre (centre_id),
    KEY idx_formations_filiere (filiere_id),
    CONSTRAINT fk_formations_centre
        FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE CASCADE,
    CONSTRAINT fk_formations_filiere
        FOREIGN KEY (filiere_id) REFERENCES filieres (id) ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Formations rattachées à une filière';

CREATE TABLE sessions (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    formation_id  INT UNSIGNED NOT NULL,
    formateur_id  INT UNSIGNED NULL,
    libelle       VARCHAR(150) NOT NULL,
    date_debut    DATE NOT NULL,
    date_fin      DATE NOT NULL,
    capacite      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    statut        ENUM('planifiee', 'en_cours', 'terminee', 'annulee') NOT NULL DEFAULT 'planifiee',
    cree_le       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_sessions_formation (formation_id),
    KEY idx_sessions_formateur (formateur_id),
    CONSTRAINT fk_sessions_formation
        FOREIGN KEY (formation_id) REFERENCES formations (id) ON DELETE CASCADE,
    CONSTRAINT fk_sessions_formateur
        FOREIGN KEY (formateur_id) REFERENCES utilisateurs (id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Sessions (promotions) d''une formation';

-- =====================================================================
-- 5. PERSONNES : APPRENANTS ET ENTREPRISES
-- =====================================================================
CREATE TABLE apprenants (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    centre_id        INT UNSIGNED NOT NULL,
    matricule        VARCHAR(30) NOT NULL,
    nom              VARCHAR(100) NOT NULL,
    prenom           VARCHAR(100) NOT NULL,
    date_naissance   DATE NULL,
    telephone        VARCHAR(30) NULL,
    email            VARCHAR(150) NULL,
    statut           ENUM('actif', 'inactif', 'en_attente') NOT NULL DEFAULT 'actif',
    cree_le          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_apprenants_matricule (centre_id, matricule),
    KEY idx_apprenants_centre (centre_id),
    CONSTRAINT fk_apprenants_centre
        FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Apprenants inscrits dans un centre';

CREATE TABLE entreprises (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    centre_id          INT UNSIGNED NOT NULL,
    nom                VARCHAR(150) NOT NULL,
    secteur            VARCHAR(150) NULL,
    ville              VARCHAR(100) NULL,
    contact_nom        VARCHAR(150) NULL,
    contact_telephone  VARCHAR(30) NULL,
    statut             ENUM('actif', 'inactif') NOT NULL DEFAULT 'actif',
    cree_le            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_entreprises_centre (centre_id),
    CONSTRAINT fk_entreprises_centre
        FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Entreprises partenaires pour les stages';

-- =====================================================================
-- 6. INSCRIPTIONS ET PAIEMENTS
-- =====================================================================
CREATE TABLE inscriptions (
    id                          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    centre_id                   INT UNSIGNED NOT NULL,
    apprenant_id                INT UNSIGNED NOT NULL,
    formation_id                INT UNSIGNED NOT NULL,
    session_id                  INT UNSIGNED NULL,
    date_inscription            DATE NOT NULL,
    frais_formation             INT UNSIGNED NOT NULL DEFAULT 0,
    libelle_frais_inscription   VARCHAR(150) NULL,
    montant_frais_inscription   INT UNSIGNED NOT NULL DEFAULT 0,
    remise                      INT UNSIGNED NOT NULL DEFAULT 0,
    majoration                  INT UNSIGNED NOT NULL DEFAULT 0,
    montant_total               INT UNSIGNED NOT NULL DEFAULT 0,
    statut                      ENUM('en_attente', 'confirmee', 'annulee', 'terminee') NOT NULL DEFAULT 'en_attente',
    notes                       TEXT NULL,
    cree_le                     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_inscriptions_centre (centre_id),
    KEY idx_inscriptions_apprenant (apprenant_id),
    KEY idx_inscriptions_formation (formation_id),
    KEY idx_inscriptions_session (session_id),
    KEY idx_inscriptions_statut (statut),
    CONSTRAINT fk_inscriptions_centre
        FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE CASCADE,
    CONSTRAINT fk_inscriptions_apprenant
        FOREIGN KEY (apprenant_id) REFERENCES apprenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_inscriptions_formation
        FOREIGN KEY (formation_id) REFERENCES formations (id) ON DELETE RESTRICT,
    CONSTRAINT fk_inscriptions_session
        FOREIGN KEY (session_id) REFERENCES sessions (id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Inscriptions des apprenants aux formations';

CREATE TABLE paiements (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    centre_id        INT UNSIGNED NOT NULL,
    inscription_id   INT UNSIGNED NOT NULL,
    date_paiement    DATE NOT NULL,
    motif            VARCHAR(150) NOT NULL,
    mode             ENUM('especes', 'wave', 'orange_money', 'virement', 'cheque', 'carte') NOT NULL DEFAULT 'especes',
    montant          INT UNSIGNED NOT NULL,
    reference_recu   VARCHAR(50) NOT NULL,
    statut           ENUM('valide', 'a_rapprocher', 'annule') NOT NULL DEFAULT 'valide',
    cree_le          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_paiements_recu (centre_id, reference_recu),
    KEY idx_paiements_inscription (inscription_id),
    KEY idx_paiements_date (date_paiement),
    CONSTRAINT fk_paiements_centre
        FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE CASCADE,
    CONSTRAINT fk_paiements_inscription
        FOREIGN KEY (inscription_id) REFERENCES inscriptions (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Règlements effectués sur les inscriptions';

-- =====================================================================
-- 7. SUIVI PÉDAGOGIQUE : PRÉSENCES, ÉVALUATIONS, STAGES
-- =====================================================================
CREATE TABLE presences (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    session_id    INT UNSIGNED NOT NULL,
    apprenant_id  INT UNSIGNED NOT NULL,
    date_presence DATE NOT NULL,
    heure_arrivee TIME NULL,
    statut        ENUM('present', 'absent', 'retard', 'excuse') NOT NULL DEFAULT 'present',
    PRIMARY KEY (id),
    UNIQUE KEY uq_presences (session_id, apprenant_id, date_presence),
    KEY idx_presences_apprenant (apprenant_id),
    CONSTRAINT fk_presences_session
        FOREIGN KEY (session_id) REFERENCES sessions (id) ON DELETE CASCADE,
    CONSTRAINT fk_presences_apprenant
        FOREIGN KEY (apprenant_id) REFERENCES apprenants (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Feuilles de présence par session et par date';

CREATE TABLE evaluations (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    session_id       INT UNSIGNED NOT NULL,
    apprenant_id     INT UNSIGNED NOT NULL,
    module           VARCHAR(150) NOT NULL,
    note             DECIMAL(4,2) NOT NULL,
    appreciation     VARCHAR(50) NULL,
    date_evaluation  DATE NOT NULL,
    cree_le          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_evaluations_session (session_id),
    KEY idx_evaluations_apprenant (apprenant_id),
    CONSTRAINT fk_evaluations_session
        FOREIGN KEY (session_id) REFERENCES sessions (id) ON DELETE CASCADE,
    CONSTRAINT fk_evaluations_apprenant
        FOREIGN KEY (apprenant_id) REFERENCES apprenants (id) ON DELETE CASCADE,
    CONSTRAINT ck_evaluations_note CHECK (note >= 0 AND note <= 20)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Notes et évaluations des apprenants';

CREATE TABLE stages (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    centre_id      INT UNSIGNED NOT NULL,
    apprenant_id   INT UNSIGNED NOT NULL,
    entreprise_id  INT UNSIGNED NULL,
    date_debut     DATE NOT NULL,
    date_fin       DATE NOT NULL,
    responsable    VARCHAR(150) NULL,
    statut         ENUM('en_cours', 'termine', 'annule') NOT NULL DEFAULT 'en_cours',
    cree_le        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_stages_centre (centre_id),
    KEY idx_stages_apprenant (apprenant_id),
    KEY idx_stages_entreprise (entreprise_id),
    CONSTRAINT fk_stages_centre
        FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE CASCADE,
    CONSTRAINT fk_stages_apprenant
        FOREIGN KEY (apprenant_id) REFERENCES apprenants (id) ON DELETE CASCADE,
    CONSTRAINT fk_stages_entreprise
        FOREIGN KEY (entreprise_id) REFERENCES entreprises (id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Stages des apprenants en entreprise';

-- =====================================================================
-- 8. DOCUMENTS OFFICIELS VÉRIFIABLES
-- =====================================================================
CREATE TABLE modeles_documents (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    centre_id         INT UNSIGNED NOT NULL,
    nom               VARCHAR(150) NOT NULL,
    description       TEXT NULL,
    texte_pied_page   TEXT NULL,
    actif             TINYINT(1) NOT NULL DEFAULT 1,
    cree_le           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_modeles_centre (centre_id),
    CONSTRAINT fk_modeles_centre
        FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Modèles d''attestations et certificats';

CREATE TABLE documents (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    centre_id          INT UNSIGNED NOT NULL,
    apprenant_id       INT UNSIGNED NULL,
    modele_id          INT UNSIGNED NULL,
    reference          VARCHAR(50) NOT NULL,
    date_emission      DATE NOT NULL,
    statut             ENUM('valide', 'annule') NOT NULL DEFAULT 'valide',
    code_verification  VARCHAR(64) NOT NULL,
    cree_le            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_documents_reference (centre_id, reference),
    UNIQUE KEY uq_documents_code (code_verification),
    KEY idx_documents_apprenant (apprenant_id),
    CONSTRAINT fk_documents_centre
        FOREIGN KEY (centre_id) REFERENCES centres (id) ON DELETE CASCADE,
    CONSTRAINT fk_documents_apprenant
        FOREIGN KEY (apprenant_id) REFERENCES apprenants (id) ON DELETE SET NULL,
    CONSTRAINT fk_documents_modele
        FOREIGN KEY (modele_id) REFERENCES modeles_documents (id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Documents officiels générés et vérifiables';

-- =====================================================================
-- JEU DE DONNÉES DE DÉMONSTRATION
-- Les marqueurs ci-dessous ne sont pas des mots de passe valides.
-- Définissez un hash avec password_hash() avant de connecter ces comptes.
-- =====================================================================

INSERT INTO centres
    (id, nom, numero_agrement, email, telephone, ville, pays, adresse, site_web, statut)
VALUES
    (1, 'Centre Horizon', 'AGR-2024-012', 'contact@horizon.sn', '+221 33 000 00 00', 'Dakar', 'Sénégal', 'Sacré-Cœur 3, Dakar', 'https://horizon.sn', 'actif'),
    (2, 'Institut Baobab', 'AGR-2023-045', 'info@baobab.sn', '+221 33 111 11 11', 'Thiès', 'Sénégal', 'Avenue Lamine Gueye, Thiès', 'https://baobab.sn', 'actif');

INSERT INTO formules_abonnement (id, nom, description, prix_mensuel, prix_annuel, actif)
VALUES
    (1, 'Essai gratuit', 'Découverte des fonctionnalités essentielles pendant 30 jours.', 0, 0, 1),
    (2, 'Essentiel', 'Gestion des apprenants, des inscriptions et de la pédagogie.', 10000, 100000, 1),
    (3, 'Akademia Pro', 'Fonctionnalités avancées, documents vérifiables et rapports.', 25000, 250000, 1),
    (4, 'Premium', 'Accompagnement complet et support prioritaire.', 50000, 500000, 1);

INSERT INTO abonnements (centre_id, formule_id, cycle, montant, date_debut, date_fin, statut)
VALUES
    (1, 1, 'mensuel', 0, '2026-11-01', NULL, 'actif'),
    (2, 3, 'annuel', 250000, '2026-01-01', '2026-12-31', 'actif');

INSERT INTO utilisateurs
    (id, centre_id, nom, prenom, email, mot_de_passe, role, specialite, telephone, statut)
VALUES
    (1, NULL, 'Akademia', 'Plateforme', 'admin@akademia.sn', '!SET_PASSWORD_HASH_BEFORE_USE!', 'super_admin', NULL, NULL, 'actif'),
    (2, 1, 'Ba', 'Mariam', 'mariam.ba@centre.sn', '!SET_PASSWORD_HASH_BEFORE_USE!', 'administrateur', 'Comptabilité', '77 111 22 33', 'actif'),
    (3, 1, 'Sarr', 'Ibrahima', 'i.sarr@centre.sn', '!SET_PASSWORD_HASH_BEFORE_USE!', 'formateur', 'Développement web', '76 222 33 44', 'actif');

INSERT INTO filieres (id, centre_id, nom, statut)
VALUES
    (1, 1, 'Sciences de gestion', 'active'),
    (2, 1, 'Informatique', 'active'),
    (3, 1, 'Communication', 'active');

INSERT INTO formations (id, centre_id, filiere_id, nom, duree_mois, frais, statut)
VALUES
    (1, 1, 1, 'Gestion comptable', 9, 450000, 'active'),
    (2, 1, 2, 'Développement web', 6, 375000, 'active'),
    (3, 1, 3, 'Marketing digital', 4, 250000, 'active');

INSERT INTO sessions (id, formation_id, formateur_id, libelle, date_debut, date_fin, capacite, statut)
VALUES
    (1, 1, 2, 'Gestion comptable · Janvier 2026', '2026-01-12', '2026-09-30', 25, 'en_cours'),
    (2, 2, 3, 'Développement web · Mars 2026', '2026-03-02', '2026-08-28', 20, 'en_cours');

INSERT INTO apprenants (id, centre_id, matricule, nom, prenom, date_naissance, telephone, email, statut)
VALUES
    (1, 1, 'SOC-2026-001', 'Diop', 'Aminata', '2003-05-12', '77 123 45 67', 'aminata@example.sn', 'actif'),
    (2, 1, 'SOC-2026-002', 'Fall', 'Moussa', '2002-09-03', '76 234 56 78', 'moussa@example.sn', 'actif'),
    (3, 1, 'SOC-2025-084', 'Ndiaye', 'Fatou', '2001-01-27', '70 345 67 89', 'fatou@example.sn', 'actif');

INSERT INTO entreprises (id, centre_id, nom, secteur, ville, contact_nom, contact_telephone, statut)
VALUES
    (1, 1, 'SunuTech', 'Technologies', 'Dakar', 'A. Ndiaye', '77 400 50 60', 'actif'),
    (2, 1, 'Cabinet Ba et Associés', 'Comptabilité', 'Dakar', 'M. Ba', '76 510 40 30', 'actif');

INSERT INTO inscriptions
    (id, centre_id, apprenant_id, formation_id, session_id, date_inscription,
     frais_formation, libelle_frais_inscription, montant_frais_inscription, remise, majoration, montant_total, statut, notes)
VALUES
    (1, 1, 1, 1, 1, '2026-11-18', 450000, 'Frais d''inscription', 50000, 0, 0, 500000, 'confirmee', 'Dossier complet'),
    (2, 1, 2, 2, 2, '2026-11-14', 375000, 'Frais d''inscription', 50000, 0, 0, 425000, 'en_attente', 'Acompte reçu'),
    (3, 1, 3, 3, NULL, '2026-11-08', 250000, 'Frais d''inscription', 50000, 0, 0, 300000, 'confirmee', NULL);

INSERT INTO paiements (centre_id, inscription_id, date_paiement, motif, mode, montant, reference_recu, statut)
VALUES
    (1, 1, '2026-11-20', 'Frais de formation', 'especes', 150000, 'RC-2026-0042', 'valide'),
    (1, 2, '2026-11-18', 'Acompte inscription', 'wave', 100000, 'RC-2026-0041', 'a_rapprocher');

INSERT INTO presences (session_id, apprenant_id, date_presence, heure_arrivee, statut)
VALUES
    (1, 1, '2026-11-20', '08:45:00', 'present'),
    (2, 2, '2026-11-20', NULL, 'absent');

INSERT INTO evaluations (session_id, apprenant_id, module, note, appreciation, date_evaluation)
VALUES
    (1, 1, 'Comptabilité générale', 16.00, 'Très bien', '2026-11-15'),
    (1, 1, 'Gestion financière', 14.00, 'Bien', '2026-11-15'),
    (1, 1, 'Droit des affaires', 15.00, 'Bien', '2026-11-15'),
    (2, 2, 'HTML et CSS', 18.00, 'Très bien', '2026-11-14');

INSERT INTO stages (centre_id, apprenant_id, entreprise_id, date_debut, date_fin, responsable, statut)
VALUES
    (1, 1, 2, '2026-09-01', '2026-11-30', 'Mariam Ba', 'en_cours'),
    (1, 2, 1, '2026-10-01', '2026-12-31', 'A. Ndiaye', 'en_cours');

INSERT INTO modeles_documents (id, centre_id, nom, description, texte_pied_page, actif)
VALUES
    (1, 1, 'Attestation de formation', 'Modèle remis à la fin d''une formation.', 'Document officiel vérifiable par QR Code.', 1),
    (2, 1, 'Certificat de réussite', 'Modèle remis aux apprenants certifiés.', 'Document officiel vérifiable par QR Code.', 1);

INSERT INTO documents (centre_id, apprenant_id, modele_id, reference, date_emission, statut, code_verification)
VALUES
    (1, 1, 1, 'DOC-2026-018', '2026-11-20', 'valide', 'AKD-7F3K-2026-018'),
    (1, 2, 2, 'DOC-2026-017', '2026-11-18', 'valide', 'AKD-9B2Q-2026-017');

-- Fin du fichier.
