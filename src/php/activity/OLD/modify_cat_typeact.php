<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
/** 1- Sélection de la catégorie et saisie de la nouvelle catégorie<br>
 *2- Sélection du type d'activité et saisie du nouveau type d'activité<br>
 *3- Exécution de l'UPDATE selon les couples renseignés via prepareAndExecute, sinon $state_DuplicateIssue
 */
// ==================================================================================
// Page dedicated to the modification of categories and types.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/check.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/activity_utils.php";
require_once $_PHP . "utils/update_utils.php";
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
$state_InvalidIssue    = -2;    // Unable to do the modification
$state_EmptyInputFormat= -3;    // Nothing was sent by the form
$state_DuplicateIssue  = -4;    // Create a duplicate

// Rough data used to define information used in the file.
$username = $_SESSION["username"];

// Placeholders
$type    = "";
$newType = "";
$category= "";
$newCategory = "";
$categorie_fortype = "";
// ==================================================================================

if(isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST['categorie']) && isset($_POST['nouvelle_categorie'])){
        $category = trim($_POST['categorie']);
        $newCategory = trim($_POST['nouvelle_categorie']);
    }

    // Le nom du champ est "nouveau_type_activite" (identique à l'attribut name du formulaire)
    if(isset($_POST['type_activite']) && isset($_POST['nouveau_type_activite']) && isset($_POST['categorie_fortype'])){
        $type = trim($_POST['type_activite']);
        $newType = trim($_POST['nouveau_type_activite']);
    }

    // La catégorie du type est envoyée par le formulaire de validation ET par celui du type (champ caché)
    if(isset($_POST['categorie_fortype'])){
        $categorie_fortype = trim($_POST['categorie_fortype']);
    }

    $is_cat_complete = (!empty($category) && !empty($newCategory));
    $is_type_complete = (!empty($type) && !empty($newType) && !empty($categorie_fortype));

    // Étape "Valider la catégorie" : seul categorie_fortype est envoyé, on affiche juste le menu des types
    $is_validation_only = (!empty($categorie_fortype) && !isset($_POST['type_activite']));

    if ($is_validation_only) {
        // Rien à modifier : le menu déroulant des types se remplit plus bas
        $page_state = $state_default;
    } elseif ($is_cat_complete && !$is_type_complete) {
        $idCategorie = getCategoryByName($bdd, $category);
        $idExistante = getCategoryByName($bdd, $newCategory);
        if($category == $newCategory){
            $page_state = $state_DuplicateIssue;
        }
        elseif ($idCategorie === null || ($idExistante !== null && $idExistante !== $idCategorie)) {
            // Catégorie introuvable, ou le nouveau nom est déjà utilisé par une autre catégorie
            $page_state = $state_InvalidIssue;
        }
        else{
            // Met à jour le nom de la catégorie.
            updateCategoryName($bdd, $idCategorie, $newCategory);
            $page_state = $state_success;
        }
    } elseif ($is_type_complete && !$is_cat_complete) {
        $idType = getTypeByName($bdd, $type);
        $idExistant = getTypeByName($bdd, $newType);
        if($type == $newType){
            $page_state = $state_DuplicateIssue;
        }
        elseif ($idType === null || ($idExistant !== null && $idExistant !== $idType)) {
            // Type introuvable, ou le nouveau nom est déjà utilisé par un autre type
            $page_state = $state_InvalidIssue;
        }
        else{
            // Met à jour le nom du type (le type est partagé : il est renommé dans toutes ses catégories).
            updateTypeName($bdd, $idType, $newType);
            $page_state = $state_success;
        }
    } else {
        $page_state = $state_EmptyInputFormat;
    }
}

// Liste des noms de catégorie.
$list_categories = getCategoryNames($bdd);
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Modifier le catalogue</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <h1 class="txt-center">Panel administrateur</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <section id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Naviguation</h2>

                <a class='link-1' href='../research_activity.php'>Chercher une activité</a>
                <a class='link-1' href='../declare_activity.php'>Déclarer une activité</a>


                <h2 class="txt-center">Information</h2>
                <?php
                if ($page_state == $state_DuplicateIssue) echo "<p>Erreur : le nouveau nom est identique à l'ancien, veuillez saisir un nom différent.</p>";
                elseif ($page_state == $state_InvalidIssue) echo "<p>Erreur : élément introuvable ou nom déjà utilisé.</p>";
                elseif ($page_state == $state_EmptyInputFormat) echo "<p>Erreur : veuillez renseigner soit la catégorie et sa modification, soit le type et sa modification.</p>";
                elseif ($page_state == $state_success) echo "<p> Modification effectuée avec succès !</p>";
                ?>
            </section>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-center">Modifier une catégorie</h2>

                    <form class="width-full" action="modify_cat_typeact.php" method="post">
                        <div class="flex-main-column form-fields">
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

                        <div class="d-flex">
                            <div class="vertical-placeholder"></div>

                            <button class="link-2" type="submit">Modifier</button>

                            <div class="vertical-placeholder"></div>
                        </div>
                    </form>

                    <div class="horizontal-placeholder"></div>
                </article>

                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-center">Modifier un type d'activité</h2>


                    <!-- Étape 1 : valider la catégorie -->
                    <form class="width-full" action="modify_cat_typeact.php" method="post">
                        <div class="flex-main-column form-fields">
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

                        <div class="d-flex">
                            <div class="vertical-placeholder"></div>

                            <button class="link-2" type="submit">Valider la catégorie</button>

                            <div class="vertical-placeholder"></div>
                        </div>
                    </form>

                    <!-- Étape 2 : choisir le type (affiché seulement après validation de la catégorie) -->
                    <?php if (!empty($categorie_fortype)) { ?>
                        <form class="width-full" action="modify_cat_typeact.php" method="post">
                            <div class="flex-main-column form-fields">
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
                                            foreach ($list_types as $curType) { ?>
                                                <option value="<?= htmlspecialchars($curType) ?>">
                                                    <?= htmlspecialchars($curType) ?>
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

                            <div class="d-flex">
                                <div class="vertical-placeholder"></div>

                                <button class="link-2" type="submit">Modifier</button>

                                <div class="vertical-placeholder"></div>
                            </div>
                        </form>
                    <?php } ?>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>