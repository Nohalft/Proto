<?php
session_start();
require "../utils/bdd_connect.php"; require "../utils/user_utils.php"; require "../utils/activity_utils.php";
/** @var $bdd PDO */
//Page state for loading
$state_default = 0;
$state_EmptyInputFormat = 1;//Aucun champ renseigné dans le formulaire
$state_DupplicateIssue = 2;//Les nouvelles valeurs sont identiques aux anciennes
$state_success = 3;//L'activité est modifiée et enregistrée dans la base de données

$username = $_SESSION["username"];
$pageState = $state_default;

// Liste de toutes les activités d'un utilisateur.
$liste_activite = getUserActivities($bdd, $username);

$activite_selectionnee = null;

if (isset($_POST["id_activite"])) {
    $activite_selectionnee = getActivity($bdd, (int)trim($_POST["id_activite"]), $username);
}

if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["modifier_activite"])) {
    if ($activite_selectionnee) {
        // Par défaut, chaque variable conserve sa valeur actuelle en base de données
        $nom_update_activite    = $activite_selectionnee["nomactivite"];
        $date_debut             = $activite_selectionnee["date_debut"];
        $date_fin               = $activite_selectionnee["date_fin"];
        $tauxencadrement        = $activite_selectionnee["tauxencadrement"];
        $nomcodirecteur         = $activite_selectionnee["nomcodirecteur"];
        $tauxcodirecteur        = $activite_selectionnee["tauxcodirecteur"];
        $modefinancement        = $activite_selectionnee["modefinancement"];
        $productionscientifique = $activite_selectionnee["productionscientifique"];

        $au_moins_un_champ_saisi = false;
        $ancienne_valeur = "Anciennes valeurs modifiées : ";

        // On ne met à jour et on ne trace que les champs renseignés dans le formulaire
        if (isset($_POST["nom_update_activite"]) && trim($_POST["nom_update_activite"]) != "") {
            $nom_update_activite = trim($_POST["nom_update_activite"]);
            $au_moins_un_champ_saisi = true;
            if ($nom_update_activite != $activite_selectionnee["nomactivite"]) {
                $ancienne_valeur = $ancienne_valeur . "[Nom : " . $activite_selectionnee["nomactivite"] . "] ";
            }
        }

        if (isset($_POST["date_debut"]) && trim($_POST["date_debut"]) != "") {
            $date_debut = trim($_POST["date_debut"]);
            $au_moins_un_champ_saisi = true;
            if ($date_debut != $activite_selectionnee["date_debut"]) {
                $ancienne_valeur = $ancienne_valeur . "[Début : " . ($activite_selectionnee["date_debut"] ?? "vide") . "] ";
            }
        }

        if (isset($_POST["date_fin"]) && trim($_POST["date_fin"]) != "") {
            $date_fin = trim($_POST["date_fin"]);
            $au_moins_un_champ_saisi = true;
            if ($date_fin != $activite_selectionnee["date_fin"]) {
                $ancienne_valeur = $ancienne_valeur . "[Fin : " . ($activite_selectionnee["date_fin"] ?? "vide") . "] ";
            }
        }

        if (isset($_POST["tauxencadrement"]) && trim($_POST["tauxencadrement"]) != "") {
            $tauxencadrement = trim($_POST["tauxencadrement"]);
            $au_moins_un_champ_saisi = true;
            if ($tauxencadrement != $activite_selectionnee["tauxencadrement"]) {
                $ancienne_valeur = $ancienne_valeur . "[Taux encadrement : " . ($activite_selectionnee["tauxencadrement"] ?? "vide") . "%] ";
            }
        }

        if (isset($_POST["nomcodirecteur"]) && trim($_POST["nomcodirecteur"]) != "") {
            $nomcodirecteur = trim($_POST["nomcodirecteur"]);
            $au_moins_un_champ_saisi = true;
            if ($nomcodirecteur != $activite_selectionnee["nomcodirecteur"]) {
                $ancienne_valeur = $ancienne_valeur . "[Co-directeur : " . ($activite_selectionnee["nomcodirecteur"] ?? "vide") . "] ";
            }
        }

        if (isset($_POST["tauxcodirecteur"]) && trim($_POST["tauxcodirecteur"]) != "") {
            $tauxcodirecteur = trim($_POST["tauxcodirecteur"]);
            $au_moins_un_champ_saisi = true;
            if ($tauxcodirecteur != $activite_selectionnee["tauxcodirecteur"]) {
                $ancienne_valeur = $ancienne_valeur . "[Taux co-directeur : " . ($activite_selectionnee["tauxcodirecteur"] ?? "vide") . "%] ";
            }
        }

        if (isset($_POST["modefinancement"]) && trim($_POST["modefinancement"]) != "") {
            $modefinancement = trim($_POST["modefinancement"]);
            $au_moins_un_champ_saisi = true;
            if ($modefinancement != $activite_selectionnee["modefinancement"]) {
                $ancienne_valeur = $ancienne_valeur . "[Financement/Organisme : " . ($activite_selectionnee["modefinancement"] ?? "vide") . "] ";
            }
        }

        if (isset($_POST["productionscientifique"]) && trim($_POST["productionscientifique"]) != "") {
            $productionscientifique = trim($_POST["productionscientifique"]);
            $au_moins_un_champ_saisi = true;
            if ($productionscientifique != $activite_selectionnee["productionscientifique"]) {
                $ancienne_valeur = $ancienne_valeur . "[Détails : " . ($activite_selectionnee["productionscientifique"] ?? "vide") . "] ";
            }
        }

        if (!$au_moins_un_champ_saisi) {
            $pageState = $state_EmptyInputFormat;
        }
        elseif (
                $nom_update_activite == $activite_selectionnee["nomactivite"] &&
                $date_debut == $activite_selectionnee["date_debut"] &&
                $date_fin == $activite_selectionnee["date_fin"] &&
                $tauxencadrement == $activite_selectionnee["tauxencadrement"] &&
                $nomcodirecteur == $activite_selectionnee["nomcodirecteur"] &&
                $tauxcodirecteur == $activite_selectionnee["tauxcodirecteur"] &&
                $modefinancement == $activite_selectionnee["modefinancement"] &&
                $productionscientifique == $activite_selectionnee["productionscientifique"]
        ) {
            $pageState = $state_DupplicateIssue;
        }
        else {
            // Mise a jour de l'activité
            updateActivity($bdd, (int)$activite_selectionnee["idactivite"], $nom_update_activite, $date_debut, $date_fin,
                    $tauxencadrement === null ? null : (int)$tauxencadrement, $nomcodirecteur,
                    $tauxcodirecteur === null ? null : (int)$tauxcodirecteur, $modefinancement, $productionscientifique);

            // Actualisation de l’activité sélectionnée.
            $activite_selectionnee = getActivity($bdd, (int)$activite_selectionnee["idactivite"]);

            // Actualisation de la liste de toutes les activités d'un utilisateur.
            $liste_activite = getUserActivities($bdd, $username);

            $pageState = $state_success;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Modifier une activité</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
    <?php include "../utils/main_header.html"; ?>

    <h1 class="txt-center">Modifier une activité</h1>

    <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
        <div class="horizontal-placeholder"></div>
        <div class="vertical-placeholder"></div>

        <nav id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
            <h2 class="txt-center">Navigation</h2>

            <a class='link-1 txt-color-bk' href='research_activity.php'>Chercher une activité</a>
            <a class='link-1 txt-color-bk' href='declare_activity.php'>Déclarer une activité</a>

            <h2 class="txt-center">Informations</h2>

            <?php
            if ($pageState == $state_EmptyInputFormat) {
                echo "<p>Champ invalide : renseignez au moins un champ à modifier.</p>";
            }
            elseif ($pageState == $state_DupplicateIssue) {
                echo "<p>Aucune modification effectuée !</p>";
            }
            elseif ($pageState == $state_success) {
                echo "<p>Activité modifiée !</p>";
                if (isset($ancienne_valeur)) {
                    echo "<p>" . htmlspecialchars($ancienne_valeur) . "</p>";
                }
            }
            ?>
        </nav>

        <div class="vertical-placeholder"></div>

        <section class="bg-color-wh d-flex flex-center flex-column display">
            <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                <h2 class="txt-center">Modification</h2>

                <form class="max-width" action="modify_activity.php" method="post">
                    <div>
                        <label>
                            Activité :
                            <select name="id_activite">
                                <option value=""> -- Choisissez l'activité --</option>
                                <?php foreach ($liste_activite as $activite) { ?>
                                    <option value="<?= htmlspecialchars($activite['idactivite']) ?>" <?php if ($activite_selectionnee['idactivite'] == $activite['idactivite']) { echo "selected"; } ?>>
                                        <?= htmlspecialchars($activite['nomactivite']) ?> (<?= htmlspecialchars($activite['nomtype']) ?>)
                                    </option>
                                <?php } ?>
                            </select>
                        </label>
                    </div>

                    <div class="horizontal-placeholder"></div>

                    <div>
                        <button type="submit">Sélectionner</button>
                    </div>
                </form>

                <?php include "./view/modify.php"; ?>

                <div class="horizontal-placeholder"></div>
            </article>
        </section>

        <div class="vertical-placeholder"></div>
    </section>

    <?php include "../utils/main_footer.html"; ?>
    </body>
</html>