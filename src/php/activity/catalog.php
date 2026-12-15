<?php
require "../utils/bdd_connect.php"; require "../utils/activity_utils.php";
/** @var $bdd PDO */

//Page state for loading
$state_default = 0; $state_EmptyInputFormat = 1; $state_duplicateIssue = 2; $state_success = 3;

$page_state = $state_default;

$val_updt = null;
// Liste des noms de type.
$typesExistants = getTypeNames($bdd);

if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST") {
        if (isset($_POST["val_updt"])) {
            $val_updt = $_POST["val_updt"];
        }

        // Traitement de l'ajout d'une catégorie
        if (isset($_POST["categorie"])) {
            $categorie = trim($_POST["categorie"]);
            if ($categorie == "") {
                $page_state = $state_EmptyInputFormat;
            } else {
                // Cherche une catégorie par son nom.
                if (getCategoryByName($bdd, $categorie) !== null) {
                    $page_state = $state_duplicateIssue;
                } else {
                    // Ajoute une nouvelle catégorie.
                    addCategory($bdd, $categorie);
                    $page_state = $state_success;
                }
            }
        }

        // Traitement de l'ajout d'un type d'activité
        if (isset($_POST["nom_type"]) && isset($_POST["cat_choose"])) {
            $nomType = trim($_POST["nom_type"]);
            $cat_choose = trim($_POST["cat_choose"]);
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

// Liste des catégories (id et nom), chargée après un éventuel ajout pour que l'affichage soit à jour.
$list_categories = getActivityCategory($bdd);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Catologue</title>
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

    <div id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
        <h2 class="txt-center">Ajouter une catégorie / un type d'activité</h2>

        <?php if ($val_updt === null): ?>
            <form class="max-width" action="catalog.php" method="post">
                <div class="d-flex flex-center flex-column form-fields">
                    <div>
                        <label>
                            Que voulez vous ajouter?
                            <select name="val_updt">
                                <option value="cat">Catégorie</option>
                                <option value="type">Type d'activité</option>
                            </select>
                        </label>
                    </div>
                </div>

                <div class="horizontal-placeholder"></div>

                <div>
                    <button type="submit">Valider</button>
                </div>
            </form>

        <?php elseif ($val_updt === "cat"): ?>
            <!-- Formulaire Catégorie -->
            <form class="max-width" action="catalog.php" method="post">
                <div class="d-flex flex-center flex-column form-fields">
                    <input type="hidden" name="val_updt" value="cat">
                    <input type="hidden" name="action_type" value="categorie">

                    <div>
                        <label>
                            Nouvelle catégorie :
                            <input type="text" name="categorie" required>
                        </label>
                    </div>
                </div>

                <div class="horizontal-placeholder"></div>

                <div>
                    <button type="submit">Ajouter la catégorie</button>
                </div>
            </form>

        <?php elseif ($val_updt === "type"): ?>
            <!-- Formulaire Type d'activité -->
            <form class="max-width" action="catalog.php" method="post">
                <div class="d-flex flex-center flex-column form-fields">
                    <input type="hidden" name="val_updt" value="type">
                    <input type="hidden" name="action_type" value="type">

                    <div>
                        <label>
                            Choisissez la catégorie
                            <select name="cat_choose">
                                <?php foreach ($list_categories as $cat) { ?>
                                    <option value="<?= htmlspecialchars($cat['nom']) ?>">
                                        <?= htmlspecialchars($cat['nom']) ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </label>
                    </div>

                    <div>
                        <label>
                            Nom du type :
                            <input type="text" name="nom_type" required>
                        </label>
                    </div>
                </div>

                <div class="horizontal-placeholder"></div>

                <div>
                    <button type="submit">Ajouter le type</button>
                </div>
            </form>
        <?php endif; ?>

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
    </div>

    <div class="vertical-placeholder"></div>

    <section class="bg-color-wh d-flex flex-center flex-column flex-1 display">
        <article class="bg-color-lg d-flex flex-center flex-column sub-display">
            <h2 class="txt-center">Catalogue actuel</h2>

            <ol>
                <?php foreach ($list_categories as $cat) {
                    // Cherche tous les types associés à une catégorie.
                    $list_types = getTypeNamesByCategorie($bdd, $cat['idcategorie']);?>
                    <li><?= htmlspecialchars($cat["nom"]) ?>
                        <ul>
                            <?php foreach ($list_types as $type) {?>
                                <li><?= htmlspecialchars($type)?></li>
                            <?php } ?>
                        </ul>
                    </li>
                <?php } ?>
            </ol>

            <div class="horizontal-placeholder"></div>
        </article>
    </section>

    <div class="vertical-placeholder"></div>
</section>

<?php include "../utils/main_footer.html"; ?>
</body>
</html>