<?php
session_start();
require "../utils/bdd_connect.php";
require "../utils/user_utils.php";

/** @var PDO $bdd */

// États de la page
$state_default = 0;
$state_EmptyInputFormat = 1; // Une des deux dates n'est pas renseignée
$state_InvalidPeriod = 2;    // La date de début est après la date de fin
$state_noActivity = 3;       // CA 2 : aucune activité sur la période
$state_success = 4;          // CA 1 : le rapport est généré

$username = $_SESSION["username"] ?? null;
$pageState = $state_default;

// Si personne n'est connecté, on renvoie vers la page de connexion
if ($username == null) {
    header("Location: ../../index.php");
    exit();
}

// Valeurs par défaut : évite les variables non définies quand le formulaire n'est pas envoyé
$periode_debut = "";
$periode_fin = "";
$fiche = null;
$statut_courant = "Non renseigné";
$liste_structures = [];
$liste_activites = [];
$nb_par_categorie = [];

// ---------------------------------------------------------------------
// 1. Traitement du formulaire (choix de la période)
// ---------------------------------------------------------------------
if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["generer_rapport"])) {
    $periode_debut = trim($_POST["periode_debut"] ?? "");
    $periode_fin   = trim($_POST["periode_fin"] ?? "");

    if ($periode_debut == "" || $periode_fin == "") {
        $pageState = $state_EmptyInputFormat;
    } elseif ($periode_debut > $periode_fin) {
        // Les dates sont au format AAAA-MM-JJ : on peut les comparer comme du texte
        $pageState = $state_InvalidPeriod;
    } else {
        // Liste des activités ayant eu lieu (même partiellement) sur une période. TODO: mettre à jour la requête avec le nouvel historique et le nouveau typage.
        // Activités de l'utilisateur qui ont eu lieu (au moins en partie) sur la période : elles commencent avant la fin de la période ET elles ne sont pas terminées avant son début
        // (date_fin NULL = activité ponctuelle ou toujours en cours)
        $liste_activites = prepareAndExecute($bdd,
            "SELECT a.nomactivite, a.date_debut, a.date_fin, a.tauxencadrement, a.nomcodirecteur,
                    a.tauxcodirecteur, a.modefinancement, a.productionscientifique,
                    t.nom AS nomtype, cat.nom AS categorie, att.nom AS role
             FROM activite a
             JOIN activiteutilisateur au ON au.idactivite = a.idactivite
             JOIN catalogue c ON c.idcatalogue = a.type
             JOIN type t ON t.idtype = c.idtype
             JOIN categorie cat ON cat.idcategorie = c.idcategorie
             LEFT JOIN attribut att ON att.idattribut = au.idattribut AND att.typeattribut = au.typeattribut
             WHERE au.utilisateur = ?
               AND a.date_debut <= ?
               AND (a.date_fin IS NULL OR a.date_fin >= ?)
             ORDER BY cat.nom, a.date_debut",
            [$username, $periode_fin, $periode_debut])->fetchAll(PDO::FETCH_ASSOC);

        if (count($liste_activites) == 0) {
            // Aucune activité, on ne génère pas de rapport
            $pageState = $state_noActivity;
        } else {
            // On récupère les informations de l'en-tête du rapport

            // L’identité de l’utilisateur.
            $fiche = prepareAndExecute($bdd,
                "SELECT nom, prenom, email_pro FROM fichepersonnel WHERE utilisateur = ?",
                [$username])->fetch(PDO::FETCH_ASSOC);

            // Le Statut de l’utilisateur.
            $statut = prepareAndExecute($bdd, // TODO: utiliser le nouveau système de statut.
                "SELECT att.nom FROM historique h
                 JOIN attribut att ON att.idattribut = h.idattribut AND att.typeattribut = h.typeattribut
                 WHERE h.utilisateur = ? AND h.typeattribut = 'statut' AND h.date_fin IS NULL",
                [$username])->fetchColumn();
            if ($statut) {
                $statut_courant = $statut;
            }

            // TODO: Utiliser getUserAffiliations($username) once the new utils system is finished.
            $liste_structures = prepareAndExecute($bdd,
                "SELECT DISTINCT s.nom FROM rattachement r
                 JOIN structure s ON s.idstructure = r.structure
                 WHERE r.utilisateur = ?
                   AND r.date_debut <= ?
                   AND (r.date_fin IS NULL OR r.date_fin >= ?)",
                [$username, $periode_fin, $periode_debut])->fetchAll(PDO::FETCH_COLUMN);

            // Nombre d'activités par catégorie (pour la synthèse)
            foreach ($liste_activites as $act) {
                if (!isset($nb_par_categorie[$act["categorie"]])) {
                    $nb_par_categorie[$act["categorie"]] = 0;
                }
                $nb_par_categorie[$act["categorie"]] = $nb_par_categorie[$act["categorie"]] + 1;
            }

            $pageState = $state_success;
        }
    }
}

// Petite fonction pour afficher une date au format jj/mm/aaaa
function afficherDate($date) {
    if ($date == null) {
        return "Non spécifiée";
    }
    return date("d/m/Y", strtotime($date));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Rapport d'activités</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
</head>

<body class="bg-color-wh d-flex flex-1 flex-column">
<?php include "../utils/main_header.html"; ?>

<h1 class="txt-center">Rapport d'activités</h1>

<section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
    <div class="horizontal-placeholder"></div>
    <div class="vertical-placeholder"></div>

    <nav id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
        <h2 class="txt-center">Navigation</h2>

        <a class='link-1 txt-color-bk' href='declare_activity.php'>Déclarer une activité</a>
        <a class='link-1 txt-color-bk' href='modify_activity.php'>Modifier une activité</a>
        <a class='link-1 txt-color-bk' href='research_activity.php'>Chercher une activité</a>

        <h2 class="txt-center">Informations</h2>

        <?php
        if ($pageState == $state_EmptyInputFormat) {
            echo "<p>Veuillez renseigner la date de début et la date de fin de la période.</p>";
        } elseif ($pageState == $state_InvalidPeriod) {
            echo "<p>La date de début doit être avant la date de fin.</p>";
        } elseif ($pageState == $state_noActivity) {
            echo "<p>Aucune activité sur cette période : impossible de générer un rapport.</p>";
        } elseif ($pageState == $state_success) {
            echo "<p>Rapport généré !</p>";
        }
        ?>
    </nav>

    <div class="vertical-placeholder"></div>

    <section class="bg-color-wh d-flex flex-center flex-column display">

        <!-- ===================== Choix de la période ===================== -->
        <article class="bg-color-lg d-flex flex-center flex-column sub-display">
            <h2>Choisir la période</h2>

            <form action="report_activity.php" method="post">
                <div>
                    <label>Du :
                        <input type="date" name="periode_debut" value="<?= htmlspecialchars($periode_debut) ?>" required>
                    </label>
                    <label>au :
                        <input type="date" name="periode_fin" value="<?= htmlspecialchars($periode_fin) ?>" required>
                    </label>
                </div>

                <button type="submit" name="generer_rapport" value="1">Générer le rapport</button>
            </form>

            <?php if ($pageState == $state_noActivity): ?>
                <!-- CA 2 : aucune activité sur la période -->
                <p>Le système ne peut pas générer de rapport : vous n'avez aucune activité déclarée
                    entre le <?= afficherDate($periode_debut) ?> et le <?= afficherDate($periode_fin) ?>.</p>
            <?php endif; ?>

            <div class="horizontal-placeholder"></div>
        </article>

        <!-- ===================== Rapport (CA 1) ===================== -->
        <?php if ($pageState == $state_success): ?>
            <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                <h2>Rapport d'activités individuel</h2>

                <!-- En-tête du rapport -->
                <div>
                    <p><strong>Nom :</strong> <?= htmlspecialchars($fiche["prenom"] . " " . $fiche["nom"]) ?></p>
                    <p><strong>Email :</strong> <?= htmlspecialchars($fiche["email_pro"]) ?></p>
                    <p><strong>Statut actuel :</strong> <?= htmlspecialchars($statut_courant) ?></p>
                    <p><strong>Structure(s) de rattachement :</strong>
                        <?= count($liste_structures) == 0 ? "Aucune" : htmlspecialchars(implode(", ", $liste_structures)) ?>
                    </p>
                    <p><strong>Période :</strong> du <?= afficherDate($periode_debut) ?> au <?= afficherDate($periode_fin) ?></p>
                    <p><strong>Rapport généré le :</strong> <?= date("d/m/Y") ?></p>
                </div>

                <!-- Synthèse : nombre d'activités par catégorie -->
                <h2>Synthèse</h2>
                <table>
                    <tr>
                        <th>Catégorie</th>
                        <th>Nombre d'activités</th>
                    </tr>
                    <?php foreach ($nb_par_categorie as $nom_categorie => $nombre): ?>
                        <tr>
                            <td><?= htmlspecialchars($nom_categorie) ?></td>
                            <td><?= $nombre ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td><strong>Total</strong></td>
                        <td><strong><?= count($liste_activites) ?></strong></td>
                    </tr>
                </table>

                <!-- Détail : un tableau par catégorie -->
                <h2>Détail des activités</h2>
                <?php
                $categorie_courante = "";
                foreach ($liste_activites as $act) {
                    // On ouvre un nouveau tableau à chaque changement de catégorie
                    if ($act["categorie"] != $categorie_courante) {
                        if ($categorie_courante != "") {
                            echo "</table>";
                        }
                        $categorie_courante = $act["categorie"];
                        echo "<h3>" . htmlspecialchars($categorie_courante) . "</h3>";
                        echo "<table><tr><th>Activité</th><th>Type</th><th>Début</th><th>Fin</th><th>Mon rôle</th><th>Précisions</th></tr>";
                    }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($act["nomactivite"]) ?></td>
                        <td><?= htmlspecialchars($act["nomtype"]) ?></td>
                        <td><?= afficherDate($act["date_debut"]) ?></td>
                        <td><?= afficherDate($act["date_fin"]) ?></td>
                        <td><?= htmlspecialchars($act["role"] ?? "Non renseigné") ?></td>
                        <td>
                            <?php if (!is_null($act["tauxencadrement"])): ?>
                                Encadrement : <?= htmlspecialchars($act["tauxencadrement"]) ?>%<br>
                            <?php endif; ?>
                            <?php if (!empty($act["nomcodirecteur"])): ?>
                                Co-directeur : <?= htmlspecialchars($act["nomcodirecteur"]) ?>
                                (<?= htmlspecialchars($act["tauxcodirecteur"] ?? "0") ?>%)<br>
                            <?php endif; ?>
                            <?php if (!empty($act["modefinancement"])): ?>
                                <?= htmlspecialchars($act["modefinancement"]) ?><br>
                            <?php endif; ?>
                            <?php if (!empty($act["productionscientifique"])): ?>
                                <?= nl2br(htmlspecialchars($act["productionscientifique"])) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php
                }
                if ($categorie_courante != "") {
                    echo "</table>";
                }
                ?>

                <div class="horizontal-placeholder"></div>

                <!-- Impression ou enregistrement en PDF via le navigateur -->
                <button type="button" onclick="window.print()">Imprimer / Enregistrer en PDF</button>

                <div class="horizontal-placeholder"></div>
            </article>
        <?php endif; ?>

    </section>

    <div class="vertical-placeholder"></div>
</section>

<?php include "../utils/main_footer.html"; ?>
</body>
</html>