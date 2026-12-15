<?php
/** 1- Sélection de la catégorie et saisie de la nouvelle catégorie
 *2- Sélection du type d'activité et saisie du nouveau type d'activité
 *3- Exécution de l'UPDATE selon les couples renseignés via prepareAndExecute, sinon $state_DupplicatIssue
 */
session_start();
require "../utils/bdd_connect.php"; require "../utils/user_utils.php"; require "../utils/update_utils.php"; require "../utils/activity_utils.php";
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
        $idCategorie = getCategoryByName($bdd, $categorie);
        $idExistante = getCategoryByName($bdd, $nouvelle_categorie);
        if($categorie == $nouvelle_categorie){
            $pageState = $state_DupplicatIssue;
        }
        elseif ($idCategorie === null || ($idExistante !== null && $idExistante !== $idCategorie)) {
            // Catégorie introuvable, ou le nouveau nom est déjà utilisé par une autre catégorie
            $pageState = $state_InvalidIssue;
        }
        else{
            // Met à jour le nom de la catégorie.
            updateCategoryName($bdd, $idCategorie, $nouvelle_categorie);
            $pageState = $state_success;
        }
    } elseif ($is_type_complete && !$is_cat_complete) {
        $idType = getTypeByName($bdd, $type_activite);
        $idExistant = getTypeByName($bdd, $nouveau_type_activite);
        if($type_activite == $nouveau_type_activite){
            $pageState = $state_DupplicatIssue;
        }
        elseif ($idType === null || ($idExistant !== null && $idExistant !== $idType)) {
            // Type introuvable, ou le nouveau nom est déjà utilisé par un autre type
            $pageState = $state_InvalidIssue;
        }
        else{
            // Met à jour le nom du type (le type est partagé : il est renommé dans toutes ses catégories).
            updateTypeName($bdd, $idType, $nouveau_type_activite);
            $pageState = $state_success;
        }
    } else {
        $pageState = $state_EmptyInputFormat;
    }
}

// Liste des noms de catégorie.
$list_categories = getCategoryNames($bdd);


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
                <h2 class="txt-center">Naviguation</h2>

                <a class='link-1 txt-color-bk' href='research_activity.php'>Chercher une activité</a>
                <a class='link-1 txt-color-bk' href='declare_activity.php'>Déclarer une activité</a>


                <h2 class="txt-center">Information</h2>
                <?php
                if ($pageState == $state_DupplicatIssue) echo "<p>Erreur : le nouveau nom est identique à l'ancien, veuillez saisir un nom différent.</p>";
                elseif ($pageState == $state_InvalidIssue) echo "<p>Erreur : élément introuvable ou nom déjà utilisé.</p>";
                elseif ($pageState == $state_EmptyInputFormat) echo "<p>Erreur : veuillez renseigner soit la catégorie et sa modification, soit le type et sa modification.</p>";
                elseif ($pageState == $state_success) echo "<p> Modification effectuée avec succès !</p>";
                ?>
            </section>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Modifier une catégorie</h2>

                    <form class="max-width" action="modify_cat_typeact.php" method="post">
                        <div class="d-flex flex-center flex-column form-fields">
                            <div>
                                <label>
                                    Catégorie :
                                    <select name="categorie" required>
                                        <option value=""> -- Choisissez la catégorie --</option>
                                        <?php foreach ($list_categories as $cat) { ?>
                                            <option value="<?= htmlspecialchars($cat) ?>">
                                                <?= htmlspecialchars($cat) ?>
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
                        </div>

                        <div>
                            <button type="submit">Modifier</button>
                        </div>
                    </form>

                    <div class="horizontal-placeholder"></div>
                </article>

                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Modifier un type d'activité</h2>


                    <!-- Étape 1 : valider la catégorie -->
                    <form class="max-width" action="modify_cat_typeact.php" method="post">
                        <div class="d-flex flex-center flex-column form-fields">
                            <div>
                                <label>
                                    Catégorie :
                                    <select name="categorie_fortype" required>
                                        <option value=""> -- Choisissez la catégorie --</option>
                                        <?php foreach ($list_categories as $cat) { ?>
                                            <option value="<?= htmlspecialchars($cat) ?>"
                                                    <?= ($cat == $categorie_fortype) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cat) ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </label>
                            </div>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div>
                            <button type="submit">Valider la catégorie</button>
                        </div>
                    </form>

                    <!-- Étape 2 : choisir le type (affiché seulement après validation de la catégorie) -->
                    <?php if (!empty($categorie_fortype)) { ?>
                        <form class="max-width" action="modify_cat_typeact.php" method="post">
                            <div class="d-flex flex-center flex-column form-fields">
                                <!-- Conserve la catégorie validée à l'envoi de ce formulaire -->
                                <input type="hidden" name="categorie_fortype" value="<?= htmlspecialchars($categorie_fortype) ?>">

                                <div>
                                    <label>
                                        Type d'activité :
                                        <select name="type_activite" required>
                                            <option value=""> -- Choisissez le type d'activité --</option>
                                            <?php
                                            // Cherche tous les types associés à une catégorie.
                                            $idCategorieForType = getCategoryByName($bdd, $categorie_fortype);
                                            $list_types = $idCategorieForType !== null ? getTypeNamesByCategorie($bdd, $idCategorieForType) : [];
                                            foreach ($list_types as $type) { ?>
                                                <option value="<?= htmlspecialchars($type) ?>">
                                                    <?= htmlspecialchars($type) ?>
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
                            </div>

                            <div class="horizontal-placeholder"></div>

                            <div>
                                <button type="submit">Modifier</button>
                            </div>
                        </form>
                    <?php } ?>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include "../utils/main_footer.html"; ?>
    </body>
</html>