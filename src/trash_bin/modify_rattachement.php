<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
/** 1- Menu déroulant pour tous les utilisateurs
 *2- Menu déroulant pour tous les noms de status
 *3- Verifier si le status n'est pas déjà affecté à l'utilisateur ou peut être affecté à l'utilisateur
 */
session_start();
require "../utils/bdd_connect.php"; require "../utils/state_utils.php";
require "../utils/user_utils.php";  require "../utils/update_utils.php";
/** @var $bdd PDO */
//Page state for loading
$state_default = 0;
$state_EmptyInputFormat = 1;//Un champ non renseigné dans le formulaire
$state_success = 3;//L'activité est déclaré et ajouté dans la base de données

$username = $_SESSION["username"];
$pageState = $state_default;

$list_users = getUsersIDs($bdd);
$list_structure = getStructuresNames($bdd);

if(isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST['utilisateur']) && isset($_POST['structure'])){
        if($_POST['utilisateur'] == "" || $_POST['structure'] == ""){
            $pageState = $state_EmptyInputFormat;
        }
        $utilisateur = $_POST['utilisateur'];
        $structure = $_POST['structure'];
        $user_statut = getUserStatusName($bdd, $utilisateur);
        addUserAffiliation($bdd, $utilisateur, $structure);
        $pageState = $state_success;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Modifier un rattachement</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../css/main_style/id.css">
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
                if ($pageState == $state_EmptyInputFormat) {
                    echo "<p>Champ invalide</p>";
                }
                elseif ($pageState == $state_success) echo "<p> Changement de structure effectué !</p>";
                ?>
            </section>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Modifier le rattachement d'un utilisateur</h2>

                    <div>
                        <form action="modify_rattachement.php" method="post">
                            <div>
                                <label>
                                    Utilisateur:
                                    <select name="utilisateur">
                                        <option> -- Choisissez l'utilisateur --</option>
                                        <?php foreach ($list_users as $user) {
                                            ?>
                                            <option value="<?= htmlspecialchars($user['utilisateur']) ?>">
                                                <?= htmlspecialchars($user['utilisateur']) ?>
                                            </option>
                                            <?php
                                        }
                                        ?>
                                    </select>

                                    <select name="structure">
                                        <option> -- Choisissez la structure--</option>
                                        <?php foreach ($list_structure as $structure) {
                                            ?>
                                            <option value="<?= htmlspecialchars($structure['nom']) ?>">
                                                <?= htmlspecialchars($structure['nom']) ?>
                                            </option>
                                            <?php
                                        }
                                        ?>
                                    </select>
                                </label>
                            </div>

                            <button type="submit">Modifier</button>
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


