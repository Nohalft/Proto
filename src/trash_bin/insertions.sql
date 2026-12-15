-- =====================================================================
-- FICHIER 2/2 : INSERTIONS
-- À exécuter après buld.sql (schéma avec mdp dans FichePersonnel)
--   Partie A : données de référence (rôles, statuts, droits, catalogue,
--              structures)
--   Partie B : jeu de test (personnels, historiques, activités)
-- Mot de passe de TOUS les comptes de test : "password"
-- =====================================================================

TRUNCATE TABLE attribut, permission, matricedroit, catalogue, structure, fichepersonnel, type, categorie,
    historique, historiquequotite, rattachement, activite, activiteutilisateur, importpublication RESTART IDENTITY;

-- #####################################################################
-- PARTIE A : DONNÉES DE RÉFÉRENCE
-- #####################################################################

-- Attribut : diminutif (idAttribut), type (role / statut / participation), nom complet
INSERT INTO Attribut (idAttribut, typeAttribut, nom) VALUES
    ('PE', 'role', 'Personnel'),
    ('RG', 'role', 'Responsable de groupe'),
    ('RD', 'role', 'Responsable de departement'),
    ('RL', 'role', 'Responsable de laboratoire'),
    ('GRH', 'role', 'Gestionnaire administratif RH'),
    ('AF', 'role', 'Administrateur fonctionnel'),
    ('DOC', 'statut', 'Doctorant'),
    ('PD', 'statut', 'Post-doctorant'),
    ('CR', 'statut', 'Chargé de recherche'),
    ('DR', 'statut', 'Directeur de recherche'),
    ('PU', 'statut', 'Professeur des universités'),
    ('MCF', 'statut', 'Maître de conférences'),
    ('TC', 'statut', 'Titulaire de chaire'),
    ('IR', 'statut', 'Ingénieur de recherche'),
    ('IE', 'statut', 'Ingénieur d''études'),
    ('TECH', 'statut', 'Technicien'),
    ('GRH', 'statut', 'Gestionnaire administratif RH'),
    ('AF', 'statut', 'Administrateur fonctionnel'),
    ('AUT', 'participation', 'Auteur'),
    ('PP', 'participation', 'Porteur de projet'),
    ('PAR', 'participation', 'Participant'),
    ('DT', 'participation', 'Directeur de thèse'),
    ('CE', 'participation', 'Co-encadrant'),
    ('DOC', 'participation', 'Doctorant'),
    ('ORG', 'participation', 'Organisateur'),
    ('RESP', 'participation', 'Responsable');

--Matrice de droits
-- Permissions :
--  1xx : modification du compte
--  2xx : modification de la fiche personnelle
--  3xx : accès spécifiques
INSERT INTO Permission VALUES
    (101, 'Créer un compte'),
    (102, 'Changer l''état actif d''un compte'),
    (201, 'Modifier les informations d''un membre'),
    (202, 'Modifier les rôles d''un membre'),
    (301, 'Accéder à des fonctions admin');

INSERT INTO MatriceDroit (idAttribut, idPerm) VALUES
    ('AF', 202),
    ('AF', 301),
    ('GRH', 101),
    ('GRH', 102),
    ('GRH', 201),
    ('GRH', 301);

--Catalogue
INSERT INTO Categorie (idcategorie, nom) VALUES
    ('PU','Publications'),
    ('ED','Encadrement doctoral'),
    ('CF','Contrats et financements'),
    ('AP','Autres produits'),
    ('RA','Rayonnement'),
    ('RE','Responsabilités'),
    ('AC','Activités collectives');

INSERT INTO Type (idtype,nom) VALUES
    -- Publications
    ('AREV',    'Article de revue'),
    ('CCL',     'Communication avec comité de lecture'),
    ('CSA',     'Communication sans actes'),
    ('OUVR',    'Ouvrage'),
    ('CO',      'Chapitre d''ouvrage'),
    ('PRPUB',   'Prépublication'),
    -- Encadrement doctoral
    ('ED',      'Encadrement doctoral'),
    ('THS',     'Thèse ou habilitation soutenue'),
    -- Contrats et financements
    ('CF',      'Contrat / financement'),
    -- Autres produits
    ('LO',      'Logiciel'),
    ('JDD',     'Jeu de données'),
    ('BR',      'Brevet'),
    -- Rayonnement
    ('EXP',     'Expertise'),
    ('AE',      'Activité éditoriale'),
    ('MA',      'Mandat'),
    ('CIM',     'Chercheur invité / mobilité'),
    ('DS',      'Diffusion scientifique'),
    -- Responsabilités
    ('RC',      'Responsabilité collective'),
    ('RP',      'Responsabilité pédagogique'),
    -- Activités collectives
    ('PR',      'Projet de recherche'),
    ('OES',     'Organisation d''événement scientifique'),
    ('GP',      'Gestion de plateforme'),
    ('EP',      'Encadrement partagé');



INSERT INTO Catalogue (idcategorie, idtype) VALUES
    -- Publications
    ('PU', 'AREV'),
    ('PU', 'CCL'),
    ('PU', 'CSA'),
    ('PU', 'OUVR'),
    ('PU', 'CO'),
    ('PU', 'PRPUB'),
    -- Encadrement doctoral
    ('ED', 'ED'),
    ('ED', 'THS'),
    -- Contrats et financements
    ('CF', 'CF'),
    -- Autres produits
    ('AP', 'LO'),
    ('AP', 'JDD'),
    ('AP', 'BR'),
    -- Rayonnement
    ('RA', 'EXP'),
    ('RA', 'AE'),
    ('RA', 'MA'),
    ('RA', 'CIM'),
    ('RA', 'DS'),
    -- Responsabilités
    ('RE', 'RC'),
    ('RE', 'RP'),
    -- Activités collectives
    ('AC', 'PR'),
    ('AC', 'OES'),
    ('AC', 'GP'),
    ('AC', 'EP');

-- Laboratoire
INSERT INTO Structure (nom, type, parent, date_debut) VALUES
    ('Laboratoire LISIC', 'LABORATOIRE', NULL, '2015-01-01');

-- 2 départements
INSERT INTO Structure (nom, type, parent, date_debut) VALUES
    ('Département Informatique',  'DEPARTEMENT', (SELECT idStructure FROM Structure WHERE nom = 'Laboratoire LISIC'), '2015-01-01'),
    ('Département Mathématiques', 'DEPARTEMENT', (SELECT idStructure FROM Structure WHERE nom = 'Laboratoire LISIC'), '2015-01-01');

-- 2 groupes par département
INSERT INTO Structure (nom, type, parent, date_debut) VALUES
    ('Groupe Intelligence Artificielle', 'GROUPE', (SELECT idStructure FROM Structure WHERE nom = 'Département Informatique'),  '2016-09-01'),
    ('Groupe Réseaux',                   'GROUPE', (SELECT idStructure FROM Structure WHERE nom = 'Département Informatique'),  '2016-09-01'),
    ('Groupe Algèbre',                   'GROUPE', (SELECT idStructure FROM Structure WHERE nom = 'Département Mathématiques'), '2016-09-01'),
    ('Groupe Statistiques',              'GROUPE', (SELECT idStructure FROM Structure WHERE nom = 'Département Mathématiques'), '2016-09-01');

-- #####################################################################
-- PARTIE B : JEU DE TEST
-- #####################################################################

-- ---------------------------------------------------------------------
-- 1. Fiches personnel (identité, contact, identifiants scientifiques)
--    email_pro est calculé automatiquement : utilisateur || '@uphf.fr'
-- ---------------------------------------------------------------------
INSERT INTO FichePersonnel (utilisateur, mdp, nom, prenom, date_naissance,
                            telephone, orcid, idhal, actif)
VALUES
    ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'Système', '1985-04-12',
     '0600000001', NULL, NULL,  TRUE),
    ('rh.martin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Martin', 'Hélène',
     '1981-09-23', '0600000002', NULL, NULL, TRUE),
    ('dupont.marie', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dupont', 'Marie', '1972-03-08',
     '0612345601', '0000-0001-1111-0001', 'marie-dupont', TRUE),
    ('leroy.paul', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Leroy', 'Paul', '1975-11-30',
     '0612345602', '0000-0001-1111-0002', 'paul-leroy', TRUE),
    ('bernard.claire', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bernard', 'Claire', '1978-06-17',
     '0612345603', '0000-0001-1111-0003', NULL, TRUE),
    ('moreau.julien', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Moreau', 'Julien', '1983-01-25',
     '0612345604', '0000-0001-1111-0004', 'julien-moreau', TRUE),
    ('petit.sophie', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Petit', 'Sophie', '1980-07-14',
     '0612345605', '0000-0001-1111-0005', 'sophie-petit', TRUE),
    ('roux.antoine', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Roux', 'Antoine', '1970-12-02',
     '0612345606', '0000-0001-1111-0006', NULL, TRUE),
    ('fournier.lea', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Fournier', 'Léa', '1986-05-19',
     '0612345607', '0000-0001-1111-0007', 'lea-fournier', TRUE),
    ('garcia.lucas', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Garcia', 'Lucas', '1995-02-11',
     '0612345608', '0000-0001-1111-0008', 'lucas-garcia', TRUE),
    ('nguyen.thi', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nguyen', 'Thi', '1997-08-29',
     '0612345609', '0000-0001-1111-0009', NULL, TRUE),
    ('lambert.hugo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lambert', 'Hugo', '1993-10-05',
     '0612345610', '0000-0001-1111-0010', 'hugo-lambert', TRUE),
    ('girard.emma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Girard', 'Emma', '1990-04-03',
     '0612345611', '0000-0001-1111-0011', NULL, TRUE),
    ('faure.thomas', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Faure', 'Thomas', '1988-09-21',
     '0612345612', NULL, NULL, TRUE),
    ('mercier.ines', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mercier', 'Inès', '1991-12-12',
     '0612345613', '0000-0001-1111-0013', NULL, TRUE),
    ('blanc.olivier', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Blanc', 'Olivier', '1974-03-27',
     '0612345614', '0000-0001-1111-0014', NULL, FALSE),
    ('chevalier.nina', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Chevalier', 'Nina', '1999-06-06',
     '0612345615', NULL, NULL, TRUE);

-- ---------------------------------------------------------------------
-- 2. Historique des statuts et des rôles (la ligne ouverte, date_fin NULL, = valeur courante)
-- ---------------------------------------------------------------------
INSERT INTO Historique (idAttribut, typeAttribut, utilisateur, date_debut, date_fin)
VALUES
    ('AF', 'statut', 'admin', '2015-01-01', NULL),
    ('GRH', 'statut', 'rh.martin', '2015-01-01', NULL),
    ('DR', 'statut', 'dupont.marie', '2015-01-01', NULL),
    ('MCF', 'statut', 'leroy.paul', '2016-09-01', '2021-08-31'),
    ('PU', 'statut', 'leroy.paul', '2021-09-01', NULL),
    ('PU', 'statut', 'bernard.claire', '2016-09-01', NULL),
    ('MCF', 'statut', 'moreau.julien', '2016-09-01', NULL),
    ('MCF', 'statut', 'petit.sophie', '2016-09-01', NULL),
    ('PU', 'statut', 'roux.antoine', '2016-09-01', NULL),
    ('CR', 'statut', 'fournier.lea', '2016-09-01', NULL),
    ('DOC', 'statut', 'garcia.lucas', '2021-10-01', '2024-09-30'),
    ('PD', 'statut', 'garcia.lucas', '2024-10-01', NULL),
    ('DOC', 'statut', 'nguyen.thi', '2022-10-01', NULL),
    ('PD', 'statut', 'lambert.hugo', '2023-09-01', NULL),
    ('IR', 'statut', 'girard.emma', '2018-03-01', NULL),
    ('TECH', 'statut', 'faure.thomas', '2019-01-01', NULL),
    ('IE', 'statut', 'mercier.ines', '2019-09-01', NULL),
    ('MCF', 'statut', 'blanc.olivier', '2016-09-01', NULL),
    ('DOC', 'statut', 'chevalier.nina', '2024-10-01', NULL),
    ('AF', 'role', 'admin', '2015-01-01', NULL),
    ('GRH', 'role', 'rh.martin', '2015-01-01', NULL),
    ('PE', 'role', 'dupont.marie', '2015-01-01', NULL),
    ('RL', 'role', 'dupont.marie', '2020-01-01', NULL),
    ('PE', 'role', 'leroy.paul', '2016-09-01', NULL),
    ('RD', 'role', 'leroy.paul', '2021-09-01', NULL),
    ('PE', 'role', 'bernard.claire', '2016-09-01', NULL),
    ('RD', 'role', 'bernard.claire', '2019-09-01', NULL),
    ('PE', 'role', 'moreau.julien', '2016-09-01', NULL),
    ('RG', 'role', 'moreau.julien', '2018-09-01', NULL),
    ('PE', 'role', 'petit.sophie', '2016-09-01', NULL),
    ('RG', 'role', 'petit.sophie', '2022-09-01', NULL),
    ('PE', 'role', 'roux.antoine', '2016-09-01', NULL),
    ('RG', 'role', 'roux.antoine', '2023-09-01', NULL),
    ('PE', 'role', 'fournier.lea', '2016-09-01', NULL),
    ('RG', 'role', 'fournier.lea', '2017-09-01', NULL),
    ('PE', 'role', 'garcia.lucas', '2021-10-01', NULL),
    ('PE', 'role', 'nguyen.thi', '2022-10-01', NULL),
    ('PE', 'role', 'lambert.hugo', '2023-09-01', NULL),
    ('PE', 'role', 'girard.emma', '2018-03-01', NULL),
    ('PE', 'role', 'faure.thomas', '2019-01-01', NULL),
    ('PE', 'role', 'mercier.ines', '2019-09-01', NULL),
    ('PE', 'role', 'blanc.olivier', '2016-09-01', NULL),
    ('RG', 'role', 'blanc.olivier', '2016-09-01', '2023-08-31'),
    ('PE', 'role', 'chevalier.nina', '2024-10-01', NULL);

-- ---------------------------------------------------------------------
-- 3. Historique des quotités
-- ---------------------------------------------------------------------
INSERT INTO HistoriqueQuotite (utilisateur, quotite, date_debut, date_fin)
VALUES
    ('admin', 0, '2015-01-01', NULL),
    ('rh.martin', 0, '2015-01-01', NULL),
    ('dupont.marie', 100, '2015-01-01', NULL),
    ('leroy.paul', 50, '2016-09-01', NULL),
    ('bernard.claire', 50, '2016-09-01', NULL),
    ('moreau.julien', 50, '2016-09-01', NULL),
    ('petit.sophie', 50, '2016-09-01', NULL),
    ('roux.antoine', 50, '2016-09-01', NULL),
    ('fournier.lea', 100, '2016-09-01', NULL),
    ('garcia.lucas', 100, '2021-10-01', NULL),
    ('nguyen.thi', 100, '2022-10-01', NULL),
    ('lambert.hugo', 100, '2023-09-01', NULL),
    ('girard.emma', 100, '2018-03-01', '2022-12-31'),
    ('girard.emma', 80, '2023-01-01', NULL),
    ('faure.thomas', 30, '2019-01-01', NULL),
    ('mercier.ines', 70, '2019-09-01', NULL),
    ('blanc.olivier', 50, '2016-09-01', '2023-08-31'),
    ('chevalier.nina', 100, '2024-10-01', NULL);

-- ---------------------------------------------------------------------
-- 4. Rattachements aux structures (estResponsable = responsable sur la période)
-- ---------------------------------------------------------------------
INSERT INTO Rattachement (utilisateur, structure, date_debut, date_fin, estResponsable)
SELECT v.utilisateur, s.idStructure, v.date_debut::date, v.date_fin::date, v.estResponsable
FROM (VALUES
          ('dupont.marie', 'Département Informatique', '2015-01-01', NULL, FALSE),
          ('dupont.marie', 'Laboratoire LISIC', '2020-01-01', NULL, TRUE),
          ('leroy.paul', 'Département Informatique', '2016-09-01', '2021-08-31', FALSE),
          ('leroy.paul', 'Département Informatique', '2021-09-01', NULL, TRUE),
          ('bernard.claire', 'Département Mathématiques', '2016-09-01', '2019-08-31', FALSE),
          ('bernard.claire', 'Département Mathématiques', '2019-09-01', NULL, TRUE),
          ('moreau.julien', 'Groupe Intelligence Artificielle', '2016-09-01', '2018-08-31', FALSE),
          ('moreau.julien', 'Groupe Intelligence Artificielle', '2018-09-01', NULL, TRUE),
          ('petit.sophie', 'Groupe Réseaux', '2016-09-01', '2022-08-31', FALSE),
          ('petit.sophie', 'Groupe Réseaux', '2022-09-01', NULL, TRUE),
          ('roux.antoine', 'Groupe Algèbre', '2016-09-01', '2023-08-31', FALSE),
          ('roux.antoine', 'Groupe Algèbre', '2023-09-01', NULL, TRUE),
          ('fournier.lea', 'Groupe Statistiques', '2016-09-01', '2017-08-31', FALSE),
          ('fournier.lea', 'Groupe Statistiques', '2017-09-01', NULL, TRUE),
          ('garcia.lucas', 'Groupe Intelligence Artificielle', '2021-10-01', NULL, FALSE),
          ('nguyen.thi', 'Groupe Réseaux', '2022-10-01', NULL, FALSE),
          ('lambert.hugo', 'Groupe Intelligence Artificielle', '2023-09-01', NULL, FALSE),
          ('lambert.hugo', 'Groupe Statistiques', '2024-01-01', NULL, FALSE),
          ('girard.emma', 'Groupe Réseaux', '2018-03-01', NULL, FALSE),
          ('faure.thomas', 'Groupe Algèbre', '2019-01-01', NULL, FALSE),
          ('mercier.ines', 'Groupe Réseaux', '2019-09-01', '2022-08-31', FALSE),
          ('mercier.ines', 'Groupe Statistiques', '2022-09-01', NULL, FALSE),
          ('blanc.olivier', 'Groupe Algèbre', '2016-09-01', '2023-08-31', TRUE),
          ('chevalier.nina', 'Groupe Algèbre', '2024-10-01', NULL, FALSE)
     ) AS v(utilisateur, nom_structure, date_debut, date_fin, estResponsable)
         JOIN Structure s ON s.nom = v.nom_structure;

-- ---------------------------------------------------------------------
-- 5. Activités (le type est retrouvé par son nom dans le Catalogue)
-- ---------------------------------------------------------------------
INSERT INTO Activite (type, nomActivite, date_debut, date_fin)
SELECT c.idCatalogue, v.nom, v.date_debut::date, v.date_fin::date
FROM (VALUES
          ('AREV', 'Federated learning for anomaly detection', '2024-05-15', NULL),
          ('AREV', 'Routage adaptatif dans les réseaux IoT', '2024-02-20', NULL),
          ('AREV', 'Théorie des groupes finis et codes correcteurs', '2025-06-10', NULL),
          ('AREV', 'Estimation bayésienne non paramétrique', '2023-11-05', NULL),
          ('AREV', 'Algèbres de Hopf et applications', '2022-11-18', NULL),
          ('CCL', 'Explainable AI for medical imaging', '2024-09-10', NULL),
          ('CSA', 'Séminaire invité : tendances en intelligence artificielle', '2025-05-12', NULL),
          ('OUVR', 'Introduction aux réseaux de neurones', '2023-09-01', NULL),
          ('CO', 'Statistiques pour la science des données', '2024-05-20', NULL),
          ('PRPUB', 'Sparse regression in high dimension', '2025-03-14', NULL),
          ('ED', 'Encadrement de la thèse de L. Garcia', '2021-10-01', '2024-09-30'),
          ('ED', 'Encadrement de la thèse de T. Nguyen', '2022-10-01', NULL),
          ('ED', 'Encadrement de la thèse de N. Chevalier', '2024-10-01', NULL),
          ('THS', 'Thèse de L. Garcia : apprentissage fédéré', '2024-09-20', NULL),
          ('CF', 'Contrat Région Hauts-de-France - IA frugale', '2024-01-01', '2026-12-31'),
          ('LO', 'Bibliothèque FedLearn', '2024-10-01', NULL),
          ('JDD', 'Corpus de trafic réseau IoT', '2023-06-01', NULL),
          ('BR', 'Procédé de compression de flux IoT', '2022-03-15', NULL),
          ('EXP', 'Expertise ANR AAPG 2024', '2024-03-01', NULL),
          ('AE', 'Relecture pour International Journal of Federated Systems', '2025-01-01', '2025-12-31'),
          ('MA', 'Membre du CNU 27e section', '2023-01-01', '2026-12-31'),
          ('CIM', 'Accueil du Pr. Tanaka (Université de Kyoto)', '2025-04-07', '2025-04-18'),
          ('DS', 'Fête de la science 2024', '2024-10-11', '2024-10-12'),
          ('RC', 'Présidence du conseil de laboratoire', '2020-01-01', NULL),
          ('RP', 'Responsable du master Data Science', '2021-09-01', NULL),
          ('PR', 'Projet interne IA frugale', '2025-01-01', '2026-12-31'),
          ('PR', 'Projet ANR DEEPNET', '2025-01-01', '2028-12-31'),
          ('PR', 'ANR DeepNet - réseaux profonds', '2025-01-01', '2028-12-31'),
          ('OES', 'Conférence LISIC Days 2024', '2024-06-17', '2024-06-19'),
          ('GP', 'Plateforme de calcul GPU', '2020-09-01', NULL),
          ('EP', 'Co-encadrement de stage M2 Réseaux / IA', '2026-03-01', '2026-08-31')
     ) AS v(type_nom, nom, date_debut, date_fin)
         JOIN Catalogue c ON c.idtype = v.type_nom;

-- ---------------------------------------------------------------------
-- 6. Participants aux activités et leur rôle (Attribut de type 'participation')
--    Rôle NULL = rôle non précisé
-- ---------------------------------------------------------------------
INSERT INTO ActiviteUtilisateur (idActivite, utilisateur, idAttribut, typeAttribut)
SELECT a.idActivite, v.utilisateur, att.idAttribut, 'participation'
FROM (VALUES
          ('Federated learning for anomaly detection', 'garcia.lucas', 'Auteur'),
          ('Federated learning for anomaly detection', 'moreau.julien', 'Auteur'),
          ('Routage adaptatif dans les réseaux IoT', 'nguyen.thi', 'Auteur'),
          ('Routage adaptatif dans les réseaux IoT', 'petit.sophie', 'Auteur'),
          ('Routage adaptatif dans les réseaux IoT', 'girard.emma', 'Auteur'),
          ('Théorie des groupes finis et codes correcteurs', 'roux.antoine', 'Auteur'),
          ('Théorie des groupes finis et codes correcteurs', 'chevalier.nina', 'Auteur'),
          ('Estimation bayésienne non paramétrique', 'fournier.lea', 'Auteur'),
          ('Estimation bayésienne non paramétrique', 'mercier.ines', 'Auteur'),
          ('Algèbres de Hopf et applications', 'blanc.olivier', 'Auteur'),
          ('Algèbres de Hopf et applications', 'roux.antoine', 'Auteur'),
          ('Explainable AI for medical imaging', 'lambert.hugo', 'Auteur'),
          ('Explainable AI for medical imaging', 'moreau.julien', 'Auteur'),
          ('Séminaire invité : tendances en intelligence artificielle', 'dupont.marie', NULL),
          ('Introduction aux réseaux de neurones', 'leroy.paul', 'Auteur'),
          ('Statistiques pour la science des données', 'fournier.lea', 'Auteur'),
          ('Sparse regression in high dimension', 'lambert.hugo', 'Auteur'),
          ('Sparse regression in high dimension', 'fournier.lea', 'Auteur'),
          ('Encadrement de la thèse de L. Garcia', 'moreau.julien', 'Directeur de thèse'),
          ('Encadrement de la thèse de L. Garcia', 'leroy.paul', 'Co-encadrant'),
          ('Encadrement de la thèse de T. Nguyen', 'petit.sophie', 'Directeur de thèse'),
          ('Encadrement de la thèse de N. Chevalier', 'roux.antoine', 'Directeur de thèse'),
          ('Thèse de L. Garcia : apprentissage fédéré', 'garcia.lucas', 'Doctorant'),
          ('Thèse de L. Garcia : apprentissage fédéré', 'moreau.julien', 'Directeur de thèse'),
          ('Contrat Région Hauts-de-France - IA frugale', 'dupont.marie', 'Porteur de projet'),
          ('Contrat Région Hauts-de-France - IA frugale', 'moreau.julien', 'Participant'),
          ('Contrat Région Hauts-de-France - IA frugale', 'petit.sophie', 'Participant'),
          ('Bibliothèque FedLearn', 'garcia.lucas', 'Auteur'),
          ('Bibliothèque FedLearn', 'lambert.hugo', 'Auteur'),
          ('Corpus de trafic réseau IoT', 'girard.emma', 'Auteur'),
          ('Corpus de trafic réseau IoT', 'nguyen.thi', 'Auteur'),
          ('Procédé de compression de flux IoT', 'girard.emma', 'Auteur'),
          ('Procédé de compression de flux IoT', 'petit.sophie', 'Auteur'),
          ('Expertise ANR AAPG 2024', 'dupont.marie', NULL),
          ('Relecture pour International Journal of Federated Systems', 'moreau.julien', NULL),
          ('Membre du CNU 27e section', 'leroy.paul', NULL),
          ('Accueil du Pr. Tanaka (Université de Kyoto)', 'lambert.hugo', NULL),
          ('Fête de la science 2024', 'mercier.ines', 'Participant'),
          ('Fête de la science 2024', 'chevalier.nina', 'Participant'),
          ('Fête de la science 2024', 'faure.thomas', 'Participant'),
          ('Présidence du conseil de laboratoire', 'dupont.marie', NULL),
          ('Responsable du master Data Science', 'fournier.lea', NULL),
          ('Projet interne IA frugale', 'moreau.julien', 'Porteur de projet'),
          ('Projet interne IA frugale', 'girard.emma', 'Participant'),
          ('Projet interne IA frugale', 'lambert.hugo', 'Participant'),
          ('Projet ANR DEEPNET', 'garcia.lucas', 'Participant'),
          ('ANR DeepNet - réseaux profonds', 'nguyen.thi', 'Participant'),
          ('Conférence LISIC Days 2024', 'dupont.marie', 'Organisateur'),
          ('Conférence LISIC Days 2024', 'leroy.paul', 'Organisateur'),
          ('Conférence LISIC Days 2024', 'bernard.claire', 'Participant'),
          ('Conférence LISIC Days 2024', 'mercier.ines', 'Participant'),
          ('Plateforme de calcul GPU', 'girard.emma', 'Responsable'),
          ('Plateforme de calcul GPU', 'faure.thomas', 'Participant'),
          ('Co-encadrement de stage M2 Réseaux / IA', 'petit.sophie', 'Co-encadrant'),
          ('Co-encadrement de stage M2 Réseaux / IA', 'moreau.julien', 'Co-encadrant')
     ) AS v(nom_activite, utilisateur, role)
         JOIN Activite a ON a.nomActivite = v.nom_activite
         LEFT JOIN Attribut att ON att.typeAttribut = 'participation' AND att.nom = v.role;

-- ---------------------------------------------------------------------
-- 6 bis. Champs propres à l'encadrement doctoral
--     (encadrement en %, co-directeur et son %, production scientifique, mode de financement)
-- ---------------------------------------------------------------------
UPDATE Activite a
SET tauxEncadrement = v.taux, nomCoDirecteur = v.nom_co, tauxCoDirecteur = v.taux_co,
    productionScientifique = v.production, modeFinancement = v.financement
FROM (VALUES
          ('Encadrement de la thèse de L. Garcia',        50,  'Paul Leroy', 50,   '1 article de revue (2024), 1 logiciel (FedLearn)', 'Contrat doctoral'),
          ('Encadrement de la thèse de T. Nguyen',        100, NULL,         NULL, '1 article de revue (2024)',                        'Financement régional'),
          ('Encadrement de la thèse de N. Chevalier',     100, NULL,         NULL, '1 article de revue (2025)',                        'Contrat doctoral'),
          ('Thèse de L. Garcia : apprentissage fédéré',   50,  'Paul Leroy', 50,   '1 article de revue (2024), 1 logiciel (FedLearn)', 'Contrat doctoral')
     ) AS v(nom_activite, taux, nom_co, taux_co, production, financement)
WHERE a.nomActivite = v.nom_activite;

-- ---------------------------------------------------------------------
-- 6 ter. Import de publications (Exemple_import.bib : une ligne du fichier = une colonne)
-- ---------------------------------------------------------------------
INSERT INTO ImportPublication (typeEntree, cle, title, journal, volume, pages, year, issn, doi, url, author, keywords, abstract) VALUES
    ('article',
     'MOURALI2026103873',
     'Designing and evaluating SG-HANDI, a serious game on an interactive tabletop with tangible objects for disability awareness in companies',
     'International Journal of Human-Computer Studies',
     '215',
     '103873',
     2026,
     '1071-5819',
     'https://doi.org/10.1016/j.ijhcs.2026.103873',
     'https://www.sciencedirect.com/science/article/pii/S1071581926001485',
     'Yosra Mourali and Maxime Bourgois Colin and Sondes Chaabane and Raja Fassi and Alice Ferrai and Yohan Guerrier and Dorothée Guilain and Christophe Kolski and Yoann Lebrun and Sophie Lepreux and Philippe Pudlo',
     'Serious game, Disability awareness, Interactive tabletop, Tangible interaction, User-centered design, Evaluation, Rfid',
     'This study describes a user-centered design and evaluation approach, informed by the Counterventions framework, for the serious game SG-HANDI. This serious game is developed on an interactive tabletop with tangible objects. The tabletop is equipped with RFID technology. SG-HANDI is intended for use in corporate disability awareness sessions. It uses tangible objects and multimedia content to engage participants in educational challenges and scenarios under facilitator guidance. An evaluation was conducted across 11 real-world awareness sessions involving 94 participants from various companies and 5 expert facilitators. Usability, user experience, acquisition of basic knowledge, and facilitation aspects were assessed through questionnaires, video recordings, and user feedback. Evaluation findings demonstrated overall positive outcomes, highlighting SG-HANDI''s potential as an engaging and effective disability awareness tool for corporate environments. Insights gained will inform further refinements for broader adoption.');

-- ---------------------------------------------------------------------
-- 7. Vérifications rapides
-- ---------------------------------------------------------------------
-- Rôles courants de chaque utilisateur
-- SELECT h.utilisateur, string_agg(a.nom, ' + ' ORDER BY a.idAttribut) AS roles
-- FROM Historique h JOIN Attribut a ON a.idAttribut = h.idAttribut AND a.type = h.typeAttribut
-- WHERE h.typeAttribut = 'role' AND h.date_fin IS NULL GROUP BY h.utilisateur ORDER BY 1;

-- Statut courant
-- SELECT h.utilisateur, a.nom FROM Historique h
-- JOIN Attribut a ON a.idAttribut = h.idAttribut AND a.type = h.typeAttribut
-- WHERE h.typeAttribut = 'statut' AND h.date_fin IS NULL ORDER BY 1;

-- Permissions d'un utilisateur (union de ses rôles courants)
-- SELECT DISTINCT p.libelle FROM Historique h
-- JOIN MatriceDroit m ON m.idAttribut = h.idAttribut
-- JOIN Permission p ON p.idPerm = m.idPerm
-- WHERE h.typeAttribut = 'role' AND h.date_fin IS NULL AND h.utilisateur = 'leroy.paul' ORDER BY 1;

-- Participants d'une activité et leur rôle
-- SELECT au.utilisateur, att.nom AS role FROM ActiviteUtilisateur au
-- JOIN Activite act ON act.idActivite = au.idActivite
-- LEFT JOIN Attribut att ON att.idAttribut = au.idAttribut AND att.type = au.typeAttribut
-- WHERE act.nomActivite = 'Projet interne IA frugale';

-- Responsables en cours
-- SELECT r.utilisateur, st.nom FROM Rattachement r JOIN Structure st ON st.idStructure = r.structure
-- WHERE r.estResponsable AND r.date_fin IS NULL ORDER BY st.nom;

-- Catalogue par catégorie
-- SELECT categorie, nomType FROM Catalogue ORDER BY categorie, nomType;

-- Champs et valeurs d'une activité
-- SELECT ch.nomChamp, COALESCE(vc.valeurTexte, vl.libelle) AS valeur
-- FROM ValeurChamp vc JOIN ChampType ch ON ch.idChamp = vc.idChamp
-- LEFT JOIN ValeurListe vl ON vl.idValeur = vc.idValeur
-- JOIN Activite a ON a.idActivite = vc.idActivite
-- WHERE a.nomActivite = 'Federated learning for anomaly detection' ORDER BY ch.ordre;

-- Fiche personnel avec email pro calculé
-- SELECT utilisateur, nom, prenom, email_pro, telephone FROM FichePersonnel;

-- Personnes parties : activités conservées
-- SELECT f.utilisateur, a.nomActivite FROM FichePersonnel f
-- JOIN ActiviteUtilisateur au ON au.utilisateur = f.utilisateur
-- JOIN Activite a ON a.idActivite = au.idActivite WHERE NOT f.actif;

-- Exemple : créer un NOUVEAU type dans le catalogue avec ses champs
-- INSERT INTO Catalogue (categorie, nomType) VALUES ('Rayonnement', 'Prix scientifique');
-- INSERT INTO ChampType (idCatalogue, nomChamp, typeDonnee, obligatoire, ordre, idListe)
-- SELECT c.idCatalogue, v.nomChamp, v.typeDonnee, v.obligatoire, v.ordre, l.idListe
-- FROM (VALUES
--     ('Intitulé du prix', 'TEXTE',  TRUE,  1, NULL),
--     ('Conférence ou organisme', 'TEXTE', FALSE, 2, NULL),
--     ('Rayonnement', 'LISTE', FALSE, 3, 'Rayonnement')
-- ) AS v(nomChamp, typeDonnee, obligatoire, ordre, nomListe)
-- CROSS JOIN (SELECT idCatalogue FROM Catalogue WHERE nomType = 'Prix scientifique') c
-- LEFT JOIN ListeValeurs l ON l.nomListe = v.nomListe;