<?php
/** US RE 3 : Consulter le tableau de bord de son périmètre
 * 1- Recherche des structures dont l'utilisateur est responsable et de leurs sous-structures (son périmètre)
 * 2- Sélection d'une structure du périmètre et d'une période (par défaut : l'année en cours)
 * 3- Affichage des effectifs par statut, des entrées, des sorties et des volumes d'activité par catégorie,
 *    sinon message "rien à afficher" s'il n'y a personne de rattaché au périmètre
 */
// ==================================================================================
// Dashboard.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/check.php";
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue
$page_state    = $state_default;

// Advanced page state
$state_notManager       = -2;   // L'utilisateur n'est responsable d'aucune structure
$state_invalidInput     = -3;   // Date manquante, invalide, ou fin avant le début
$state_invalidStructure = -4;   // Structure hors du périmètre de l'utilisateur
$state_emptyPerimeter   = -5;   // Aucune personne rattachée au périmètre (CA 2)

// Rough data used to define information used in the file.
$username = $_SESSION["username"];

// Placeholders
$debut= date("Y") . "-01-01";
$fin  = date("Y") . "-12-31";
$nom_structure = "";
$effectifs= [];      // [nom du statut => nombre de personnels]
$entrees  = 0;
$sorties  = 0;
$volumes  = [];      // [nom de la catégorie => nombre d'activités]


// Structures du périmètre : celles dont l'utilisateur est responsable (rattachement en cours)
// et toutes leurs sous-structures (laboratoire -> départements -> groupes).
// "chemin" sert à trier la liste dans l'ordre de l'arbre, "niveau" à l'indenter.
$sql = "WITH RECURSIVE perimetre AS (
            SELECT s.idStructure, s.nom, 0 AS niveau, s.nom::text AS chemin
            FROM Rattachement r JOIN Structure s ON s.idStructure = r.structure
            WHERE r.utilisateur = :user AND r.estResponsable AND r.date_fin IS NULL AND s.date_fin IS NULL
            UNION
            SELECT s.idStructure, s.nom, p.niveau + 1, p.chemin || ' > ' || s.nom
            FROM Structure s JOIN perimetre p ON s.parent = p.idStructure
            WHERE s.date_fin IS NULL
        )
        SELECT idStructure, nom, MIN(niveau) AS niveau, MIN(chemin) AS chemin
        FROM perimetre
        GROUP BY idStructure, nom
        ORDER BY chemin";
$liste_structures = prepareAndExecute($bdd, $sql, ["user" => $username])->fetchAll(PDO::FETCH_ASSOC);
// ==================================================================================

if (!$liste_structures) {
    $page_state   = $state_notManager;
    $id_structure = 0;
} else {
    $id_structure = (int)$liste_structures[0]["idstructure"];
}

// Le tableau de bord s'affiche dès l'ouverture de la page (GET) puis à chaque changement de paramètres (POST)
if ($page_state === $state_default) {
    if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST") {
        $id_structure = (int)($_POST["structure"] ?? 0);
        $debut = trim($_POST["debut"] ?? "");
        $fin = trim($_POST["fin"] ?? "");
    }

    // Une date est valide si elle est au format AAAA-MM-JJ et existe dans le calendrier
    $date_debut = DateTime::createFromFormat("Y-m-d", $debut);
    $date_fin = DateTime::createFromFormat("Y-m-d", $fin);
    $dates_valides = $date_debut && $date_debut->format("Y-m-d") === $debut
        && $date_fin && $date_fin->format("Y-m-d") === $fin;

    // La structure choisie doit faire partie du périmètre (évite un id modifié à la main dans le formulaire)
    $dans_perimetre = false;
    foreach ($liste_structures as $s) {
        if ((int)$s["idstructure"] === $id_structure) {
            $dans_perimetre = true;
            $nom_structure = $s["nom"];
        }
    }

    if (!$dates_valides || $fin < $debut) {
        $page_state = $state_invalidInput;
    }
    elseif (!$dans_perimetre) {
        $page_state = $state_invalidStructure;
    }
    else {
        // Identifiants de la structure choisie et de toutes ses sous-structures,
        // au format tableau PostgreSQL ("{1,2,3}") pour les requêtes avec "= ANY(...)"
        $req = $bdd->prepare("WITH RECURSIVE arbre AS (
                                  SELECT idStructure FROM Structure WHERE idStructure = :id
                                  UNION
                                  SELECT s.idStructure FROM Structure s JOIN arbre a ON s.parent = a.idStructure
                              )
                              SELECT idStructure FROM arbre");
        $req->execute(["id" => $id_structure]);
        $ids_structures = $req->fetchAll(PDO::FETCH_COLUMN);
        $ids_pg = "{" . implode(",", array_map("intval", $ids_structures)) . "}";
        $ids_pg_texte = "{" . implode(",", array_map(function ($id) { return '"' . (int)$id . '"'; }, $ids_structures)) . "}";

        // Effectifs par statut : personnels actifs avec un rattachement en cours dans le périmètre
        $req = $bdd->prepare("SELECT COALESCE(att.nom, 'Non renseigné') AS statut, COUNT(DISTINCT f.utilisateur) AS nb
                              FROM FichePersonnel f
                              JOIN Rattachement r ON r.utilisateur = f.utilisateur
                              LEFT JOIN Attribut att ON att.idAttribut = f.statut AND att.typeAttribut = f.statutType
                              WHERE r.structure = ANY(:ids::int[]) AND r.date_fin IS NULL AND f.actif
                              GROUP BY att.nom
                              ORDER BY statut");
        $req->execute(["ids" => $ids_pg]);
        foreach ($req->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $effectifs[$ligne["statut"]] = (int)$ligne["nb"];
        }

        if (!$effectifs) {
            $page_state = $state_emptyPerimeter;
        }
        else {
            // Entrées et sorties sur la période : journal des rattachements (table Historique),
            // "ajout" = entrée, "retrait" = sortie ; idElement (texte) contient l'id de la structure
            $req = $bdd->prepare("SELECT action, COUNT(*) AS nb
                                  FROM Historique
                                  WHERE type = 'rattachement' AND idElement = ANY(:idsTexte::text[])
                                    AND instant::date BETWEEN :debut::date AND :fin::date
                                  GROUP BY action");
            $req->execute(["idsTexte" => $ids_pg_texte, "debut" => $debut, "fin" => $fin]);
            foreach ($req->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
                if ($ligne["action"] === "ajout") $entrees = (int)$ligne["nb"];
                elseif ($ligne["action"] === "retrait") $sorties = (int)$ligne["nb"];
            }

            // Volumes d'activité par catégorie sur la période.
            // Une activité compte si un de ses participants est rattaché au périmètre et si elle se déroule
            // sur la période. Sans date de fin, publications (PU), autres produits (AP) et thèses soutenues (THS)
            // sont ponctuelles (date de début = date de fin) ; les autres activités sont considérées en cours.
            $req = $bdd->prepare("SELECT cat.nom, COUNT(DISTINCT a.idActivite) AS nb
                                  FROM Categorie cat
                                  LEFT JOIN Catalogue c ON c.idCategorie = cat.idCategorie
                                  LEFT JOIN Activite a ON a.idCatalogue = c.idCatalogue
                                      AND a.date_debut <= :fin::date
                                      AND COALESCE(a.date_fin,
                                                   CASE WHEN c.idCategorie IN ('PU', 'AP') OR c.idType = 'THS' THEN a.date_debut
                                                        ELSE 'infinity'::date END) >= :debut::date
                                      AND EXISTS (SELECT 1 FROM ActiviteUtilisateur au
                                                  JOIN Rattachement r ON r.utilisateur = au.utilisateur
                                                  WHERE au.idActivite = a.idActivite AND au.confirme AND r.structure = ANY(:ids::int[]))
                                  GROUP BY cat.nom
                                  ORDER BY cat.nom");
            $req->execute(["ids" => $ids_pg, "debut" => $debut, "fin" => $fin]);
            foreach ($req->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
                $volumes[$ligne["nom"]] = (int)$ligne["nb"];
            }

            $page_state = $state_success;
        }
    }
}
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Tableau de bord</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Tableau de bord</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class="link-1" href="../profile.php">Retour au profil</a>

                <h2 class="txt-center">Informations</h2>
                <?php
                if ($page_state == $state_notManager) echo "<p>Vous n'êtes responsable d'aucune structure : aucun périmètre à afficher.</p>";
                elseif ($page_state == $state_invalidInput) echo "<p>Erreur : renseignez les deux dates, avec une date de fin postérieure à la date de début.</p>";
                elseif ($page_state == $state_invalidStructure) echo "<p>Erreur : cette structure ne fait pas partie de votre périmètre.</p>";
                elseif ($page_state == $state_emptyPerimeter) echo "<p>Il n'y a rien à afficher : aucune personne n'est rattachée à ce périmètre.</p>";
                ?>
            </nav>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <?php if ($page_state !== $state_notManager) { ?>
                    <article class="bg-color-lg flex-main-column sub-display">
                        <h2 class="txt-center">Périmètre et période</h2>

                        <form class="width-full" action="dashboard.php" method="post">
                            <div class="flex-main-column form-fields">
                                <div>
                                    <label>
                                        Périmètre :
                                        <select name="structure" required>
                                            <!-- FIXME: dashboard and phpstr_repeat aren't defined here -->
                                            <?php foreach ($liste_structures as $s) { ?>
                                                <option value="<?= (int)$s["idstructure"] ?>" <?= (int)$s["idstructure"] === $id_structure ? "selected" : "" ?>>
                                                    <?= dashboard . phpstr_repeat("- ", (int)$s["niveau"]) . htmlspecialchars($s["nom"]) ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </label>
                                </div>

                                <div class="flex-main-row">
                                    <label>
                                        Du
                                        <input class="bg-color-wh" type="date" name="debut" value="<?= htmlspecialchars($debut) ?>" required>
                                    </label>

                                    <div class="vertical-placeholder"></div>

                                    <label>
                                        au
                                        <input class="bg-color-wh" type="date" name="fin" value="<?= htmlspecialchars($fin) ?>" required>
                                    </label>
                                </div>
                            </div>

                            <div class="horizontal-placeholder"></div>

                            <div class="d-flex">
                                <div class="vertical-placeholder"></div>

                                <button class="link-2" type="submit">Afficher</button>

                                <div class="vertical-placeholder"></div>
                            </div>
                        </form>

                        <div class="horizontal-placeholder"></div>
                    </article>
                <?php } ?>

                <?php if ($page_state === $state_success) { ?>
                    <article class="bg-color-lg flex-main-column sub-display">
                        <h2 class="txt-center"><?= htmlspecialchars($nom_structure) ?></h2>
                        <p class="txt-center">Période : du <?= date("d/m/Y", strtotime($debut)) ?> au <?= date("d/m/Y", strtotime($fin)) ?></p>

                        <div class="flex-main-row">
                            <section class="d-flex flex-center flex-column">
                                <h3 class="txt-center">Effectifs par statut</h3>
                                <table>
                                    <thead>
                                        <tr>
                                            <th class="bg-color-mg">Statut</th>
                                            <th class="bg-color-mg">Effectif</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($effectifs as $statut => $nb) { ?>
                                            <tr>
                                                <td class="bg-color-wh"><?= htmlspecialchars($statut) ?></td>
                                                <td class="bg-color-wh txt-center"><?= $nb ?></td>
                                            </tr>
                                        <?php } ?>
                                        <tr>
                                            <th class="bg-color-wh">Total</th>
                                            <th class="bg-color-wh"><?= array_sum($effectifs) ?></th>
                                        </tr>
                                    </tbody>
                                </table>
                            </section>

                            <div class="vertical-placeholder"></div>

                            <section class="flex-main-column">
                                <h3 class="txt-center">Entrées et sorties</h3>
                                <table>
                                    <tbody>
                                        <tr>
                                            <td>Entrées</td>
                                            <td class="bg-color-wh txt-center"><?= $entrees ?></td>
                                        </tr>
                                        <tr>
                                            <td>Sorties</td>
                                            <td class="bg-color-wh txt-center"><?= $sorties ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </section>

                            <div class="vertical-placeholder"></div>

                            <section class="flex-main-column">
                                <h3 class="txt-center">Volumes d'activité par catégorie</h3>
                                <table>
                                    <thead>
                                        <tr>
                                            <th class="bg-color-mg">Catégorie</th>
                                            <th class="bg-color-mg">Activités</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($volumes as $categorie => $nb) { ?>
                                            <tr>
                                                <td class="bg-color-wh"><?= htmlspecialchars($categorie) ?></td>
                                                <td class="bg-color-wh txt-center"><?= $nb ?></td>
                                            </tr>
                                        <?php } ?>
                                        <tr>
                                            <th class="bg-color-wh">Total</th>
                                            <th class="bg-color-wh"><?= array_sum($volumes) ?></th>
                                        </tr>
                                    </tbody>
                                </table>
                            </section>
                        </div>

                        <div class="horizontal-placeholder"></div>
                    </article>
                <?php } ?>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>
