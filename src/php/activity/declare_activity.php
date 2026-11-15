<?php
session_start();
require "../utils/bdd_connect.php"; require "../utils/user_utils.php"; require "../utils/state_utils.php";
/** @var $bdd PDO */
//Page state for loading
$state_default = 0;
$state_EmptyInputFormat = 1;//Un champ non renseigné dans le formulaire
$state_success = 4;//L'activité est déclaré et ajouter dans la base de données
$state_duplicateIssue = 2;//L'activité génère un doublon
$username = $_SESSION["username"];
$pageState = $state_default;


$liste_groupe = prepareAndExecute($bdd,
        "SELECT s.nom
                        FROM structure as s
                        JOIN rattachement as r ON r.structure = s.idstructure 
                        WHERE r.utilisateur = :user", [$username])->fetchAll(PDO::FETCH_COLUMN);

$list_categories = $bdd->query("SELECT DISTINCT categorie FROM Catalogue")->fetchAll(PDO::FETCH_ASSOC);
if(isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST"){
    if (isset($_POST["type_activite"])) {//Le type d'activité n'a pas été renseigner
        $type_activite = trim($_POST["type_activite"]);
        if ($type_activite == "") {
            $pageState = $state_EmptyInputFormat;
        }
    }
    if (isset($_POST["nom_groupe"])) {
        $nom_groupe = trim($_POST["nom_groupe"]);
        if ($nom_groupe == "") {//Le nom du groupe n'a pas été renseigner
            $pageState = $state_EmptyInputFormat;
        }
    }
    if (isset($_POST["nom_activite"])) {//Le nom de l'activité n'a pas été renseigner
        $nom_activite = trim($_POST["nom_activite"]);
        if ($nom_activite == "") {
            $pageState = $state_EmptyInputFormat;
        }
    }
    if ($pageState == $state_default) {//Tous les champs ont été rensignés
        $activite = prepareAndExecute($bdd, "SELECT activite.nomactivite, str.nom, cat.nomtype FROM activite
        JOIN catalogue cat ON activite.type   = cat.idcatalogue JOIN activiteutilisateur au ON activite.idactivite = au.idactivite
        JOIN fichepersonnel fp ON fp.utilisateur = au.utilisateur
        JOIN rattachement rat ON fp.utilisateur = rat.utilisateur JOIN structure str ON rat.structure = str.idstructure
        WHERE activite.nomactivite = ? and str.nom = ? and cat.nomtype = ?;", [$nom_activite, $nom_groupe, $type_activite]);
        $ligne_res = $activite->fetch();
        if($ligne_res){//On vérifie si l'activité à déclarer ne figure pas déjà dans la bdd
            $pageState = $state_duplicateIssue;
        }
    }
}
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

                <a class='link-1 txt-color-bk' href='modify_activity.php'>Modifier une activité</a>

                <h2 class="txt-center">Informations</h2>

                <?php
                if ($pageState == $state_EmptyInputFormat) {
                    echo "<p>Champ invalide</p>";
                }
                elseif ($pageState == $state_duplicateIssue) echo "<p>Activité déjà déclarée</p>";
                elseif ($pageState == $state_success) echo "<p> Activité déclarée! </p>";
                ?>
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
                                            <optgroup label=<?= htmlspecialchars($cat["categorie"])?>>
                                                <?php
                                                $list_types = prepareAndExecute($bdd, "SELECT DISTINCT nomtype FROM Catalogue WHERE categorie = ?", [$cat["categorie"]])->fetchAll();
                                                foreach ($list_types as $type) {?>
                                                <option value="<?= htmlspecialchars($type["nomtype"])?>"><?= htmlspecialchars($type["nomtype"])?></option>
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