-- =====================================================================
-- FICHIER 1/2 : CRÉATION DU SCHÉMA
-- À exécuter en premier. Les données sont dans insertions.sql
-- =====================================================================

DROP TABLE IF EXISTS Attribut, FichePersonnel, Permission, MatriceDroit,
    Catalogue, Activite, ActiviteUtilisateur,
    Structure, Rattachement, Historique, HistoriqueQuotite,
    ImportPublication, Categorie, Type CASCADE;

-- ---------------------------------------------------------------------
-- Utilisateurs, attributs (rôles, statuts, participations) et droits
-- ---------------------------------------------------------------------
-- idAttribut = diminutif (ex. 'AF'), type = 'role' | 'statut' | 'participation',
-- nom = nom complet (ex. 'Administrateur fonctionnel')
CREATE TABLE Attribut (
    idAttribut      VARCHAR(4),
    typeAttribut    VARCHAR(13) CHECK (typeAttribut IN ('role', 'statut', 'participation')),
    nom             TEXT NOT NULL,
    PRIMARY KEY     (idAttribut, typeAttribut),
    UNIQUE          (typeAttribut, nom)
);

CREATE TABLE FichePersonnel (
    utilisateur     TEXT PRIMARY KEY,
    mdp             TEXT NOT NULL,
    -- Identité
    nom             TEXT NOT NULL,
    prenom          TEXT NOT NULL,
    date_naissance  DATE,
    -- Contact (téléphone en TEXT pour conserver le 0 initial)
    email_pro       TEXT GENERATED ALWAYS AS (utilisateur || '@uphf.fr') STORED,
    telephone       TEXT,
    -- Identifiants de la communauté scientifique (clés de rapprochement des imports)
    orcid           TEXT UNIQUE,
    idhal           TEXT UNIQUE,
    idref           TEXT UNIQUE,
    -- État du compte
    actif           BOOLEAN NOT NULL
);

CREATE TABLE Permission (
    idPerm          INT PRIMARY KEY,
    libelle         TEXT UNIQUE NOT NULL
);

-- Droits : un rôle (Attribut de type 'role') a plusieurs permissions
CREATE TABLE MatriceDroit (
    idAttribut      VARCHAR(4) NOT NULL,
    typeAttribut    VARCHAR(13) NOT NULL        DEFAULT 'role' CHECK (typeAttribut = 'role'),
    idPerm          INT NOT NULL                REFERENCES Permission(idPerm),
    PRIMARY KEY     (idAttribut, idPerm),
    FOREIGN KEY     (idAttribut, typeAttribut)  REFERENCES Attribut(idAttribut, typeAttribut)
);

-- ---------------------------------------------------------------------
-- Catalogue des types d'activités et champs associés à chaque type
-- ---------------------------------------------------------------------
CREATE TABLE Categorie (
    idCategorie     VARCHAR(5)  PRIMARY KEY,
    nom             TEXT
);

CREATE TABLE Type (
    idType          VARCHAR(5)  PRIMARY KEY,
    nom             TEXT
);

CREATE TABLE Catalogue (
    idCatalogue     INT         GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    idCategorie     VARCHAR(5)  REFERENCES Categorie,
    idType          VARCHAR(5)  REFERENCES Type
);

-- ---------------------------------------------------------------------
-- Activités
-- ---------------------------------------------------------------------
CREATE TABLE Activite (
    idActivite      INT     GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    type            INT     NOT NULL REFERENCES Catalogue(idCatalogue),
    nomActivite     TEXT    NOT NULL,
    date_debut      DATE,     -- date de publication, de début du projet, etc.
    date_fin        DATE,
    -- Champs propres à l'encadrement doctoral (NULL pour les autres types d'activité)
    tauxEncadrement INT     CHECK (tauxEncadrement BETWEEN 0 AND 100),     -- encadrement (%)
    nomCoDirecteur  TEXT,
    tauxCoDirecteur INT     CHECK (tauxCoDirecteur BETWEEN 0 AND 100),     -- % du co-directeur
    productionScientifique  TEXT,
    modeFinancement TEXT,
    CHECK (date_fin IS NULL OR date_debut IS NULL OR date_fin >= date_debut)
);

-- Participation d'un utilisateur à une activité, avec son rôle dans cette activité
-- (Attribut de type 'participation' : Auteur, Porteur de projet, Directeur de thèse...).
-- idAttribut est facultatif : NULL si le rôle n'est pas précisé.
CREATE TABLE ActiviteUtilisateur (
    idActivite INT NOT NULL REFERENCES Activite(idActivite),
    utilisateur TEXT NOT NULL REFERENCES FichePersonnel(utilisateur),
    idAttribut VARCHAR(4),
    typeAttribut VARCHAR(13) NOT NULL DEFAULT 'participation' CHECK (typeAttribut = 'participation'),
    PRIMARY KEY (idActivite, utilisateur),
    FOREIGN KEY (idAttribut, typeAttribut) REFERENCES Attribut(idAttribut, typeAttribut)
);

-- ---------------------------------------------------------------------
-- Imports de publications (prévisualisation -> anomalies -> validation)
-- ---------------------------------------------------------------------
-- ---------------------------------------------------------------------
-- Import de publications depuis un fichier .bib
-- Une ligne = une entrée du fichier. Les colonnes portent le nom des lignes du .bib
-- (title, journal, volume...) et ne contiennent que la valeur de la ligne.
-- ---------------------------------------------------------------------
CREATE TABLE ImportPublication (
    idImport    INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    typeEntree  TEXT NOT NULL,        -- 1re ligne : @article{...  ->  article
    cle         TEXT NOT NULL,        -- 1re ligne : clé de l'entrée (ex. MOURALI2026103873)
    title       TEXT NOT NULL,
    journal     TEXT,
    volume      TEXT,
    pages       TEXT,
    year        INT,
    issn        TEXT,
    doi         TEXT UNIQUE,          -- évite d'importer deux fois la même publication
    url         TEXT,
    author      TEXT,                 -- auteurs séparés par " and ", comme dans le .bib
    keywords    TEXT,
    abstract    TEXT
);

-- ---------------------------------------------------------------------
-- Organisation (laboratoire, département, groupe) et historisation
-- ---------------------------------------------------------------------
CREATE TABLE Structure (
    idStructure INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nom TEXT UNIQUE NOT NULL,
    type TEXT NOT NULL CHECK (type IN ('LABORATOIRE', 'DEPARTEMENT', 'GROUPE')),
    parent INT REFERENCES Structure(idStructure),   -- groupe -> département -> laboratoire
    date_debut DATE NOT NULL,
    date_fin DATE,
    CHECK (date_fin IS NULL OR date_fin >= date_debut),
    CHECK ((type = 'LABORATOIRE') = (parent IS NULL))
);

CREATE TABLE Rattachement (
    utilisateur TEXT NOT NULL REFERENCES FichePersonnel(utilisateur),
    structure INT NOT NULL REFERENCES Structure(idStructure),
    date_debut TIMESTAMP NOT NULL DEFAULT now(),
    date_fin TIMESTAMP,
    estResponsable BOOLEAN NOT NULL DEFAULT FALSE,   -- responsable de cette structure sur la période
    PRIMARY KEY (utilisateur, structure, date_debut),
    CHECK (date_fin IS NULL OR date_fin >= date_debut)
);

CREATE TABLE HistoriqueQuotite (
    utilisateur TEXT NOT NULL REFERENCES FichePersonnel(utilisateur),
    quotite INT NOT NULL,
    date_debut TIMESTAMP NOT NULL DEFAULT now(),
    date_fin TIMESTAMP,
    PRIMARY KEY (utilisateur, date_debut),
    CHECK (date_fin IS NULL OR date_fin >= date_debut)
);

-- Historique des rôles et des statuts.
-- La valeur courante d'un rôle ou d'un statut est la ligne dont date_fin est NULL.
-- (Les participations aux activités sont dans ActiviteUtilisateur.)
CREATE TABLE Historique (
    idAttribut VARCHAR(4) NOT NULL,
    typeAttribut VARCHAR(13) NOT NULL CHECK (typeAttribut IN ('role', 'statut')),
    utilisateur TEXT NOT NULL REFERENCES FichePersonnel(utilisateur),
    date_debut TIMESTAMP NOT NULL DEFAULT now(),
    date_fin TIMESTAMP,
    PRIMARY KEY (idAttribut, typeAttribut, utilisateur, date_debut),
    FOREIGN KEY (idAttribut, typeAttribut) REFERENCES Attribut(idAttribut, typeAttribut),
    CHECK (date_fin IS NULL OR date_fin >= date_debut)
);