<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// ==================================================================================
// Page displaying all types ordered by categories.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/check.php";
require_once $_PHP . "utils/activity_utils.php";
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
$page_state = $state_default;

// Advanced page state
$state_EmptyInputFormat = -2;
$state_duplicateIssue   = -3;

// Rough data used to define information used in the file.
$types      = getActivityType($bdd);        // List of all types
$categories = getActivityCategory($bdd);    // List of all Categories

// Placeholders for visual modification
// depending on the choice between type and category
$updating = null;
// ==================================================================================

if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST") {
        if (isset($_POST["updating"])) {
            $updating = $_POST["updating"];
        }

        // Traitement de l'ajout d'une catégorie
        if (isset($_POST["newCategory"])) {
            $categorie = trim($_POST["category"]);
            if ($categorie == "") {
                $page_state = $state_EmptyInputFormat;
            } else {
                // Cherche une catégorie par son nom.
                if (getCategoryByName($bdd, $categorie) !== null) {
                    $page_state = $state_duplicateIssue;
                } else {
                    // Ajoute une nouvelle catégorie.
                    addCategory($bdd, $categorie);
                    $categories = getActivityCategory($bdd);
                    $page_state      = $state_success;
                }
            }
        }

        // Traitement de l'ajout d'un type d'activité
        if (isset($_POST["newType"])) {
            $nomType = trim($_POST["type"]);
            $cat_choose = trim($_POST["category"]);
            if ($nomType == "") {
                $page_state = $state_EmptyInputFormat;
            } else {
                // Cherche un type par son nom et la catégorie choisie.
                $idCategorie = getCategoryByName($bdd, $cat_choose);
                if ($idCategorie === null) {
                    $page_state = $state_EmptyInputFormat;
                } elseif (getTypeByName($bdd, $nomType) !== null) {
                    $page_state = $state_duplicateIssue;
                } else {
                    // Ajoute un nouveau type et son entrée dans le catalogue (tout ou rien).
                    $bdd->beginTransaction();
                    try {
                        $idType = addType($bdd, $nomType);
                        addCatalogueEntry($bdd, $idCategorie, $idType);
                        $bdd->commit();
                        $page_state = $state_success;
                    } catch (PDOException $e) {
                        $bdd->rollBack();
                        throw $e;
                    }
                }
            }
        }
}
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Catalogue</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>
    
        <h1 class="txt-center">Catalogue</h1>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>
    
            <section id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Ajouter une catégorie / un type d'activité</h2>
    
                <form class="width-full" action="catalog.php" method="post">
                    <div class="flex-main-column form-fields">
                        <div>
                            <label>
                                Que voulez vous ajouter?
                                <select>
                                    <option>---Choisir---</option>
                                    <option value="category">Catégorie</option>
                                    <option value="type">Type d'activité</option>
                                </select>
                            </label>
                        </div>
                    </div>
    
                    <div class="horizontal-placeholder"></div>

                    <div class="d-flex">
                        <div class="vertical-placeholder"></div>

                        <button class="link-2" type="submit">Valider</button>

                        <div class="vertical-placeholder"></div>
                    </div>
                </form>
    
                <?php if ($updating === "category") {
                    include "./view/create_category.php";
                } elseif ($updating === "type") {
                    include "./view/create_type.php";
                } ?>
    
                <?php
                if ($page_state == $state_EmptyInputFormat) {
                    echo "<p>Saisissez un nom de catégorie ou un type d'activité.</p>";
                }
                elseif ($page_state == $state_duplicateIssue) {
                    echo "<p>Impossible d'ajouter : cette entrée existe déjà dans le catalogue.</p>";
                }
                elseif ($page_state == $state_success) {
                    echo "<p>L'élément a bien été ajouté au catalogue.</p>";
                }
                ?>
            </section>
    
            <div class="vertical-placeholder"></div>
    
            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <?php include "./view/catalog.php" ?>
    
                    <div class="horizontal-placeholder"></div>
                </article>
            </section>
    
            <div class="vertical-placeholder"></div>
        </section>
    
        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>