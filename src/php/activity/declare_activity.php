<?php
session_start();
require "../utils/bdd_connect.php"; require "../utils/user_utils.php";
/** @var $bdd PDO */
$username = $_SESSION["username"];

// Liste des nom de structure rattachée à l'utilisateur.
$liste_groupe = prepareAndExecute($bdd, // TODO: use getUserAffiliationsName($bdd, $username)
        "SELECT s.nom
                        FROM structure as s
                        JOIN rattachement as r ON r.structure = s.idstructure 
                        WHERE r.utilisateur = :user", [$username])->fetchAll(PDO::FETCH_COLUMN);

// Liste des noms de catégorie. // TODO: use getCategoryNames($bdd)
$list_categories = $bdd->query("SELECT DISTINCT nom FROM Categorie")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Déclarer une activité</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <?php include "../utils/main_header.html"; ?>

        <h1 class="txt-center">Déclarer une activité</h1>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class='link-1 txt-color-bk' href='research_activity.php'>Chercher une activité</a>
                <a class='link-1 txt-color-bk' href='modify_activity.php'>Modifier une activité</a>

                <h2 class="txt-center">Informations</h2>
            </nav>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2></h2>

                    <div>
                        <form action="form_declare_activity.php" method="post">
                            <div>
                                <label>
                                    Groupe:
                                    <select name="nom_groupe">
                                        <option value=""> -- Choisissez un groupe --</option>
                                        <?php foreach ($liste_groupe as $groupe) {
                                        ?>
                                            <option value="<?= htmlspecialchars($groupe) ?>">
                                                <?= htmlspecialchars($groupe) ?>
                                            </option>
                                        <?php
                                        }
                                        ?>
                                    </select>
                                </label>
                            </div>

                            <div>
                                <label>Type d'activité ou publication :
                                    <select name="type_activite">
                                        <option value="">-- Choisissez une option --</option>
                                        <?php foreach ($list_categories as $cat) {?>
                                            <optgroup label=<?= htmlspecialchars($cat["nom"])?>>
                                                <?php
                                                // Cherche tous les types associés à une catégorie. TODO: use getTypeByCategorie(getCategoryByNames($bdd, $cat["nom"]))
                                                $list_types = prepareAndExecute($bdd, "SELECT DISTINCT t.nom FROM Type t JOIN Catalogue cata USING (idType) JOIN Categorie cat ON cat.idCategorie = cata.idCategorie WHERE cat.nom = ?", [$cat["nom"]])->fetchAll();
                                                foreach ($list_types as $type) {?>
                                                <option value="<?= htmlspecialchars($type["nom"])?>"><?= htmlspecialchars($type["nom"])?></option>
                                                <?php }?>
                                            </optgroup>
                                        <?php }?>
                                    </select>
                                </label>
                            </div>

                            <div>
                                <label>
                                    Nom de l'activité:
                                    <input type="text" name="nom_activite">
                                </label>
                            </div>

                            <button type="submit">Ajouter</button>
                        </form>
                    </div>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>
        <?php include "../utils/main_footer.html"; ?>
    </body>
</html>