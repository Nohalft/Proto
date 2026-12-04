<?php
/** 1- Sélection de la catégorie et saisie de la nouvelle catégorie
 *2- Sélection du type d'activité et saisie du nouveau type d'activité
 *3- Exécution de l'UPDATE selon les couples renseignés via prepareAndExecute, sinon $state_DupplicatIssue
 */
session_start();
require "../utils/bdd_connect.php"; require "../utils/user_utils.php"; require "../utils/update_utils.php";
/** @var $bdd PDO */


//Page state for loading
$state_default = 0;
$state_EmptyInputFormat = 1;//Un champ non renseigné dans le formulaire
$state_InvalidIssue = 2;//La modification ne peut pas être effectuée
$state_success = 3;//L'activité est déclaré et ajouter dans la base de données
$state_DupplicatIssue = 4;//Condition non respectée

$username = $_SESSION["username"];
$pageState = $state_default;

// Valeurs par défaut : évite les variables non définies quand le formulaire n'est pas envoyé
$categorie = "";
$nouvelle_categorie = "";
$type_activite = "";
$nouveau_type_activite = "";
$categorie_fortype = "";

if(isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST['categorie']) && isset($_POST['nouvelle_categorie'])){
        $categorie = trim($_POST['categorie']);
        $nouvelle_categorie = trim($_POST['nouvelle_categorie']);
    }

    // Le nom du champ est "nouveau_type_activite" (identique à l'attribut name du formulaire)
    if(isset($_POST['type_activite']) && isset($_POST['nouveau_type_activite']) && isset($_POST['categorie_fortype'])){
        $type_activite = trim($_POST['type_activite']);
        $nouveau_type_activite = trim($_POST['nouveau_type_activite']);
    }

    // La catégorie du type est envoyée par le formulaire de validation ET par celui du type (champ caché)
    if(isset($_POST['categorie_fortype'])){
        $categorie_fortype = trim($_POST['categorie_fortype']);
    }

    $is_cat_complete = (!empty($categorie) && !empty($nouvelle_categorie));
    $is_type_complete = (!empty($type_activite) && !empty($nouveau_type_activite) && !empty($categorie_fortype));

    // Étape "Valider la catégorie" : seul categorie_fortype est envoyé, on affiche juste le menu des types
    $is_validation_only = (!empty($categorie_fortype) && !isset($_POST['type_activite']));

    if ($is_validation_only) {
        // Rien à modifier : le menu déroulant des types se remplit plus bas
        $pageState = $state_default;
    } elseif ($is_cat_complete && !$is_type_complete) {
        if($categorie == $nouvelle_categorie){
            $pageState = $state_DupplicatIssue;
        }
        else{
            // Met à jour le nom de la catégorie.
            prepareAndExecute(
                    $bdd, // TODO: corriger système de typage
                    "UPDATE Catalogue SET categorie = :nouvelle WHERE categorie = :ancienne",
                    [':nouvelle' => $nouvelle_categorie, ':ancienne' => $categorie]
            );
            $pageState = $state_success;
        }
    } elseif ($is_type_complete && !$is_cat_complete) {
        if($type_activite == $nouveau_type_activite){
            $pageState = $state_DupplicatIssue;
        }
        else{
            // Met à jour le nom du type.
            prepareAndExecute(
                    $bdd, // TODO: corriger système de typage
                    "UPDATE Catalogue SET nomType = :nouveau WHERE nomType = :ancien AND categorie = :categorie_fortype",
                    [':nouveau' => $nouveau_type_activite, ':ancien' => $type_activite, ':categorie_fortype' => $categorie_fortype]
            );
            $pageState = $state_success;
        }
    } else {
        $pageState = $state_EmptyInputFormat;
    }
}

// Liste des noms de catégorie.
// TODO: corriger système de typage
$list_categories = $bdd->query("SELECT DISTINCT categorie FROM Catalogue")->fetchAll(PDO::FETCH_ASSOC);


?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Modifier le catalogue</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <?php include "../utils/main_header.html"; ?>

        <h1 class="txt-center">Panel administrateur</h1>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <section id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Information</h2>
                <?php
                if ($pageState == $state_DupplicatIssue) echo "<p>Erreur : le nouveau nom est identique à l'ancien, veuillez saisir un nom différent.</p>";
                elseif ($pageState == $state_EmptyInputFormat) echo "<p>Erreur : veuillez renseigner soit la catégorie et sa modification, soit le type et sa modification.</p>";
                elseif ($pageState == $state_success) echo "<p> Modification effectuée avec succès !</p>";
                ?>
            </section>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Modifier une catégorie</h2>

                    <div>
                        <form action="modify_cat_typeact.php" method="post">
                            <div>
                                <label>
                                    Catégorie :
                                    <select name="categorie" required>
                                        <option value=""> -- Choisissez la catégorie --</option>
                                        <?php foreach ($list_categories as $cat) { ?>
                                            <option value="<?= htmlspecialchars($cat['categorie']) ?>">
                                                <?= htmlspecialchars($cat['categorie']) ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </label>
                            </div>

                            <div>
                                <label>
                                    Modification :
                                    <input type="text" name="nouvelle_categorie" placeholder="Nouvelle catégorie" required>
                                </label>
                            </div>

                            <button type="submit">Modifier</button>
                        </form>
                    </div>

                    <div class="horizontal-placeholder"></div>
                </article>

                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Modifier un type d'activité</h2>

                    <div>
                        <!-- Étape 1 : valider la catégorie -->
                        <form action="modify_cat_typeact.php" method="post">
                            <label>
                                Catégorie :
                                <select name="categorie_fortype" required>
                                    <option value=""> -- Choisissez la catégorie --</option>
                                    <?php foreach ($list_categories as $cat) { ?>
                                        <option value="<?= htmlspecialchars($cat['categorie']) ?>"
                                                <?= ($cat['categorie'] == $categorie_fortype) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['categorie']) ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </label>
                            <button type="submit">Valider la catégorie</button>
                        </form>

                        <!-- Étape 2 : choisir le type (affiché seulement après validation de la catégorie) -->
                        <?php if (!empty($categorie_fortype)) { ?>
                            <form action="modify_cat_typeact.php" method="post">
                                <!-- Conserve la catégorie validée à l'envoi de ce formulaire -->
                                <input type="hidden" name="categorie_fortype" value="<?= htmlspecialchars($categorie_fortype) ?>">

                                <div>
                                    <label>
                                        Type d'activité :
                                        <select name="type_activite" required>
                                            <option value=""> -- Choisissez le type d'activité --</option>
                                            <?php
                                            // Cherche tous les types associés à une catégorie.
                                            // TODO: corriger système de typage
                                            $list_types = prepareAndExecute($bdd, "SELECT DISTINCT nomtype FROM Catalogue WHERE categorie = :cat", [':cat' => $categorie_fortype])->fetchAll(PDO::FETCH_ASSOC);
                                            foreach ($list_types as $type) { ?>
                                                <option value="<?= htmlspecialchars($type['nomtype']) ?>">
                                                    <?= htmlspecialchars($type['nomtype']) ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </label>
                                </div>

                                <div>
                                    <label>
                                        Modification :
                                        <input type="text" name="nouveau_type_activite" placeholder="Nouveau type d'activité" required>
                                    </label>
                                </div>

                                <button type="submit">Modifier</button>
                            </form>
                        <?php } ?>
                    </div>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include "../utils/main_footer.html"; ?>
    </body>
</html>