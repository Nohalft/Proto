-- =====================================================================
-- FICHIER 1/2 : CRÉATION DU SCHÉMA
-- À exécuter en premier. Les données sont dans insertions.sql
-- =====================================================================

DROP TABLE IF EXISTS Campagne, Rappel, Echeance, Attribut, FichePersonnel, RoleUtilisateur, Permission, MatriceDroit,
    Catalogue, Activite, ActiviteUtilisateur,
    Structure, Rattachement, Historique, HistoriqueQuotite,
    PublicationUtilisateur, ImportPublication, LotImport, Categorie, Type CASCADE;

-- ---------------------------------------------------------------------
-- Attributs (rôles, statuts, participations) et droits
-- ---------------------------------------------------------------------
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
    -- État du compte
    statut          VARCHAR(4),
    statutType      VARCHAR(13) DEFAULT 'statut' CHECK ( statutType = 'statut' ),
    quotite         INT NOT NULL DEFAULT 0 CHECK ( quotite >= 0 AND quotite <= 100),
    actif           BOOLEAN NOT NULL,
    -- Identifiants de la communauté scientifique (clés de rapprochement des imports)
    orcid           TEXT UNIQUE,
    idhal           TEXT UNIQUE,
    idref           TEXT UNIQUE
);

CREATE TABLE RoleUtilisateur(
    idRole          VARCHAR(4) NOT NULL,
    typeAttribut    VARCHAR(13) NOT NULL DEFAULT 'role' CHECK ( typeAttribut = 'role' ),
    utilisateur     TEXT NOT NULL REFERENCES FichePersonnel(utilisateur),
    PRIMARY KEY     (idRole, utilisateur),
    FOREIGN KEY     (idRole, typeAttribut) REFERENCES Attribut(idAttribut, typeAttribut)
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
    nom             TEXT NOT NULL
);

CREATE TABLE Type (
    idType          VARCHAR(5)  PRIMARY KEY,
    nom             TEXT NOT NULL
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
    idCatalogue     INT     NOT NULL REFERENCES Catalogue,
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
-- Une personne ajoutée par quelqu'un d'autre est en attente (confirme = FALSE) jusqu'à ce qu'elle accepte ;
-- si elle refuse, la ligne est supprimée.
CREATE TABLE ActiviteUtilisateur (
    idActivite      INT     NOT NULL REFERENCES Activite,
    utilisateur     TEXT    NOT NULL REFERENCES FichePersonnel,
    idAttribut      VARCHAR(4),
    typeAttribut    VARCHAR(13) NOT NULL DEFAULT 'participation' CHECK (typeAttribut = 'participation'),
    confirme        BOOLEAN NOT NULL DEFAULT TRUE,
    invitePar       TEXT    REFERENCES FichePersonnel,      -- qui l'a ajoutée (NULL si elle s'est déclarée elle-même)
    date_ajout      TIMESTAMP NOT NULL DEFAULT NOW(),       -- date de la saisie
    CHECK (confirme OR invitePar IS NOT NULL),
    FOREIGN KEY (idAttribut, typeAttribut) REFERENCES Attribut,
    PRIMARY KEY (idActivite, utilisateur)
);

-- ---------------------------------------------------------------------
-- Campagnes de saisie : les activités de la période de référence sont à déclarer
-- entre la date d'ouverture et la date de clôture (incluses).
-- ---------------------------------------------------------------------
CREATE TABLE Campagne (
    idCampagne      INT     GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    periode_debut   DATE    NOT NULL,       -- période de référence
    periode_fin     DATE    NOT NULL,
    date_ouverture  DATE    NOT NULL,       -- la campagne devient visible par les personnels
    date_cloture    DATE    NOT NULL,       -- dernier jour de saisie
    auteur          TEXT    NOT NULL REFERENCES FichePersonnel(utilisateur),
    date_gel        TIMESTAMP,              -- NULL tant que la campagne n'est pas gelée ; ensuite, les données
    gelePar         TEXT    REFERENCES FichePersonnel(utilisateur),     -- de la période ne sont plus modifiables
    CHECK (periode_fin >= periode_debut),
    CHECK (date_cloture >= date_ouverture),
    CHECK ((date_gel IS NULL) = (gelePar IS NULL))
);

-- ---------------------------------------------------------------------
-- Rappels envoyés par mail (voir php/cron/send_reminders.php)
-- ---------------------------------------------------------------------
-- Une ligne par personne ayant paramétré un rappel. Durées en jours, NULL = rappel désactivé.
CREATE TABLE Rappel (
    utilisateur         TEXT PRIMARY KEY REFERENCES FichePersonnel(utilisateur),
    frequence           INT CHECK (frequence BETWEEN 1 AND 365),    -- rappel périodique
    frequence_depuis    DATE,       -- dernier rappel envoyé (ou jour du paramétrage)
    absence             INT CHECK (absence BETWEEN 1 AND 365),      -- durée maximum sans saisie
    absence_depuis      DATE,       -- jour du paramétrage, utilisé si la personne n'a encore rien saisi
    absence_relance     DATE,       -- dernière relance envoyée
    CHECK ((frequence IS NULL) = (frequence_depuis IS NULL)),
    CHECK ((absence IS NULL) = (absence_depuis IS NULL))
);

-- Échéances personnelles, par exemple la date de retour d'un appel à projets
CREATE TABLE Echeance (
    idEcheance      INT     GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    utilisateur     TEXT    NOT NULL REFERENCES FichePersonnel(utilisateur),
    nom             TEXT    NOT NULL,
    date_echeance   DATE    NOT NULL,
    date_rappel     DATE    NOT NULL,
    envoye          TIMESTAMP,              -- NULL tant que le rappel n'est pas envoyé
    CHECK (date_rappel <= date_echeance)
);

-- ---------------------------------------------------------------------
-- Imports de publications (prévisualisation -> anomalies -> validation)
-- ---------------------------------------------------------------------
-- Un lot = un import validé. Il permet de retrouver, et donc de retirer, ce que cet import a ajouté. Un lot annulé est conservé (date_annulation renseignée) pour garder une trace.
CREATE TABLE LotImport (
    idLot           INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    utilisateur     TEXT NOT NULL REFERENCES FichePersonnel(utilisateur),   -- auteur de l'import
    fichier         TEXT NOT NULL,                                          -- nom du fichier .bib
    nbPublications  INT NOT NULL CHECK (nbPublications > 0),                -- publications liées à l'utilisateur par cet import
    date_import     TIMESTAMP NOT NULL DEFAULT NOW(),
    date_annulation TIMESTAMP                                               -- NULL tant que l'import n'est pas annulé
);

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
    abstract    TEXT,
    idLot       INT REFERENCES LotImport(idLot)   -- import qui a créé la publication (NULL si inconnu : jeu de test)
);

-- Auteurs d'une publication importée. Une publication n'existe qu'une fois en base : si un co-auteur
-- l'importe à son tour, il est rattaché à la publication existante au lieu d'en créer une seconde.
-- L'import rattache aussi les co-auteurs reconnus parmi les personnels : une personne peut donc être
-- rattachée par plusieurs imports (le sien et ceux de ses co-auteurs), d'où idLot dans la clé.
CREATE TABLE PublicationUtilisateur (
    idImport    INT     NOT NULL REFERENCES ImportPublication(idImport),
    utilisateur TEXT    NOT NULL REFERENCES FichePersonnel(utilisateur),
    idLot       INT     NOT NULL REFERENCES LotImport(idLot),   -- import qui a créé ce rattachement
    confirme    BOOLEAN NOT NULL DEFAULT TRUE,                  -- FALSE : co-auteur invité, en attente de sa réponse
    PRIMARY KEY (idImport, utilisateur, idLot)
);

-- ---------------------------------------------------------------------
-- Organisation (laboratoire, département, groupe) et historisation
-- ---------------------------------------------------------------------
CREATE TABLE Structure (
    idStructure INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nom         TEXT UNIQUE NOT NULL,
    type        TEXT NOT NULL CHECK (type IN ('LABORATOIRE', 'DEPARTEMENT', 'GROUPE')),
    parent      INT REFERENCES Structure(idStructure),   -- groupe -> département -> laboratoire
    date_fin    DATE,
    CHECK       ((type = 'LABORATOIRE') = (parent IS NULL))
);

CREATE TABLE Rattachement (
    utilisateur     TEXT NOT NULL REFERENCES FichePersonnel(utilisateur),
    structure       INT NOT NULL REFERENCES Structure(idStructure),
    estResponsable  BOOLEAN NOT NULL DEFAULT FALSE,   -- responsable de cette structure sur la période
    quotite         INT NOT NULL DEFAULT 0 CHECK ( quotite >= 0 AND quotite <= 100),
    date_fin        TIMESTAMP,
    PRIMARY KEY     (utilisateur, structure)
);

-- ---------------------------------------------------------------------
-- Journalisation des changements (ajouts, suppression et mise à jour)
-- ---------------------------------------------------------------------
CREATE TABLE Historique (
    idHistorique    BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,        -- L'id de l'entrée générée automatiquement.
    idElement       VARCHAR(8) NOT NULL,                                    -- L'id de l'élément (accepte le textuel et numérique).
    libellee        TEXT NOT NULL,                                          -- La libellée de l'élément (comme son nom, sa description, etc).
    type            VARCHAR(50) NOT NULL CHECK (type IN ('role', 'statut', 'rattachement', 'quotite')), -- Le type d'élément affecté.
    action          VARCHAR(30) NOT NULL CHECK (action IN ('ajout', 'retrait', 'maj')),                 -- L'action effectuée.
    auteur          TEXT NOT NULL REFERENCES fichepersonnel(utilisateur),   -- Utilisateur à la source du changement.
    cible           TEXT REFERENCES fichepersonnel(utilisateur),            -- Utilisateur visé par le changement (NULL si aucun).
    instant         TIMESTAMP NOT NULL DEFAULT NOW(),                       -- Date et heure du changement (Par défaut : le moment de l'insert).
    ancienne        TEXT,                                                   -- Nouvelle valeur de l'élément (NULL si 'ajout').
    nouvelle        TEXT                                                    -- Ancienne valeur de l'élément (NULL si 'retrait').
);