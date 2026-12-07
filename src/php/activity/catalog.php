<?php
require "../utils/bdd_connect.php";
/** @var $bdd PDO */

//Page state for loading
$state_default = 0; $state_EmptyInputFormat = 1; $state_duplicateIssue = 2; $state_success = 3;

$page_state = $state_default;

$val_updt = null;
// Liste des noms de catégorie.
// TODO: getCategory($bdd)
$list_categories = $bdd->query("SELECT DISTINCT nom FROM Categorie ")->fetchAll(PDO::FETCH_ASSOC);
// Catalog display
// Liste des noms de type. TODO: getTypeNames($bdd)
$typesExistants = $bdd->query("SELECT nom FROM Type")->fetchAll();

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
                // Cherche une catégorie par son nom. TODO: getCategoryByName($bdd)
                $existant = prepareAndExecute($bdd, "SELECT nom FROM Categorie WHERE LOWER(nom) = LOWER(?)", [$categorie])->fetchColumn();
                if ($existant) {
                    $page_state = $state_duplicateIssue;
                } else {
                    // Ajoute une nouvelle catégorie.
                    prepareAndExecute($bdd, "INSERT INTO Categorie (idCategorie, nom) VALUES (UPPER(LEFT(REPLACE(?, ' ', ''), 5)), ?)", [$categorie, $categorie]);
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
                // Cherche un type par son nom.
                $existant = prepareAndExecute($bdd, "SELECT nom FROM Type WHERE LOWER(nom) = LOWER(?)", [$nomType])->fetchColumn();
                if ($existant) {
                    $page_state = $state_duplicateIssue;
                } else {
                    // Ajoute un nouveau type. TODO: getTypeByName($bdd)
                    $idType = prepareAndExecute($bdd, "INSERT INTO Type (idType, nom) VALUES (UPPER(LEFT(REPLACE(?, ' ', ''), 5)), ?) RETURNING idType", [$nomType, $nomType])->fetchColumn();

                    // Doit ajouter une entrée au catalogue.
                    // REMARQUE: Ne marche probablement pas car il n’y a pas "VALUE"
                    prepareAndExecute($bdd, "INSERT INTO Catalogue (idCategorie, idType) SELECT idCategorie, ? FROM Categorie WHERE nom = ?", [$idType, $cat_choose]);
                    $page_state = $state_success;
                }
            }
        }
}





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
            <form action="catalog.php" method="post">
                <div>
                    <label>
                        Que voulez vous ajouter?
                        <select name="val_updt">
                            <option value="cat">Catégorie</option>
                            <option value="type">Type d'activité</option>
                        </select>
                    </label>
                </div>

                <button type="submit">Valider</button>
            </form>

        <?php elseif ($val_updt === "cat"): ?>
            <!-- Formulaire Catégorie -->
            <form action="catalog.php" method="post">
                <input type="hidden" name="val_updt" value="cat">
                <input type="hidden" name="action_type" value="categorie">

                <div>
                    <label>
                        Nouvelle catégorie :
                        <input type="text" name="categorie" required>
                    </label>
                </div>

                <button type="submit">Ajouter la catégorie</button>
            </form>

        <?php elseif ($val_updt === "type"): ?>
            <!-- Formulaire Type d'activité -->
            <form action="catalog.php" method="post">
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

                <button type="submit">Ajouter</button>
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
                    // Cherche tous les types associés à une catégorie. TODO: getTypeById($bdd, getTypeByCategorie($bdd, $cat['idcategorie']))
                    $list_types = prepareAndExecute($bdd, "SELECT DISTINCT t.nom FROM Catalogue c JOIN Type t USING (idType) JOIN categorie cat USING (idcategorie) WHERE cat.nom = ?", [$cat["nom"]])->fetchAll();?>
                    <li><?= htmlspecialchars($cat["nom"]) ?>
                        <ul>
                            <?php foreach ($list_types as $type) {?>
                                <li><?= htmlspecialchars($type["nom"])?></li>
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