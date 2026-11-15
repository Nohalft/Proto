<?php
session_start();
require "../utils/bdd_connect.php"; require "../utils/user_utils.php"; require "../utils/state_utils.php";
/** @var $bdd PDO */
//Page state for loading
$state_default = 0;
$state_EmptyInputFormat = 1;//Un champ non renseigné dans le formulaire
$state_DupplicateIssue= 2;//Le nom de la nouvelle activité est la même que le nom d'origine
$state_success = 3;//L'activité est modifiée et ajouter dans la base de données

$username = $_SESSION["username"];
$pageState = $state_default;

$liste_activite = prepareAndExecute($bdd, 'SELECT a.nomactivite FROM activite as a JOIN activiteutilisateur as au ON au.idactivite = a.idactivite WHERE au.utilisateur = ?', [$username])->fetchall();

if(isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST['nom_update_activite']) && isset($_POST['nom_activite'])){
        $nom_update_activite = $_POST['nom_update_activite'];
        $nom_activite = $_POST['nom_activite'];
        if($nom_update_activite == "" || $nom_activite == ""){
            $pageState = $state_EmptyInputFormat;
        }
        if($nom_update_activite == $nom_activite){
            $pageState = $state_DupplicateIssue;
        }
        $update_activite = prepareAndExecute($bdd,"UPDATE Activite SET nomactivite = ? WHERE nomactivite = (SELECT a.nomactivite FROM activite as a JOIN activiteutilisateur as au ON au.idactivite = a.idactivite WHERE au.utilisateur = ? AND a.nomactivite = ?)",[$nom_update_activite, $username, $nom_activite]);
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

            <section id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Informations</h2>

                <?php
                if ($pageState == $state_EmptyInputFormat) {
                    echo "<p>Champ invalide</p>";
                }
                elseif ($pageState == $state_DupplicateIssue) {echo "<p> L'activité porte déjà ce nom! </p>";}
                elseif ($pageState == $state_success) echo "<p> Activité modifiée! </p>";
                ?>
            </section>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Modification</h2>

                    <div>
                        <form action="modify_activity.php" method="post">
                            <div>
                                <label>
                                    Activite:
                                    <select name="nom_activite">
                                        <option> -- Choisissez l'activité --</option>
                                        <?php foreach ($liste_activite as $activite) {
                                            ?>
                                            <option value="<?= htmlspecialchars($activite['nomactivite']) ?>">
                                                <?= htmlspecialchars($activite['nomactivite']) ?>
                                            </option>
                                            <?php
                                        }
                                        ?>
                                    </select>
                                </label>
                            </div>

                            <div>
                                <label>
                                    Modification:
                                    <input type="text" name="nom_update_activite">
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