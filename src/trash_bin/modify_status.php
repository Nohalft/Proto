<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
/** 1- Menu déroulant pour tous les utilisateurs
 *2- Menu déroulant pour tous les nom de status
 *3- Verifier si le status n'est pas déjà affecté à l'utilisateur ou peut être affecté à l'utilisateur
 */
session_start();
require "./utils/bdd_connect.php"; require "./utils/state_utils.php";
require "./utils/user_utils.php";  require "./utils/update_utils.php";
/** @var $bdd PDO */
//Page state for loading
$state_default = 0;
$state_EmptyInputFormat = 1;//Un champ non renseigné dans le formulaire
$state_DuplicateIssue= 2;//Le statut est déjà affecté à l'utilisateur
$state_InvalidIssue = 3;//Le statut ne peut pas être affecté à l'utilisateur
$state_success = 4;//L'activité est déclaré et ajouter dans la base de données

$username = $_SESSION["username"];
$pageState = $state_default;

$list_users = getUsersIDs($bdd);
$list_status = getStatusNames($bdd);

if(isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST['utilisateur']) && isset($_POST['statut'])){
        if($_POST['utilisateur'] == "" || $_POST['statut'] == ""){
            $pageState = $state_EmptyInputFormat;
        }
        $utilisateur = $_POST['utilisateur'];
        $statut = $_POST['statut'];
        $user_statut = getUserStatus($bdd, $utilisateur);
        if ($statut == $user_statut) {
            $pageState = $state_DuplicateIssue;
        }
        else{
            updateUserStatus($bdd, $utilisateur, $statut);
            $pageState = $state_success;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Paneau admin</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <header class="bg-color-bu d-flex">
            <div class="placeholder d-flex flex-1 flex-center"></div>

            <div class="d-flex flex-1">
                <a href="../php/index.php"><img src="../img/Logo_UPHF.png" alt="Logo UPHF" id="logo"></a>
            </div>

            <div class="d-flex flex-1 flex-right">
                <a class="link-1 txt-color-bk" href="../php/profile.php">Profile</a>
            </div>
        </header>

        <h1 class="txt-center">Modifier le statut d'un utilisateur</h1>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>

            <section id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Information</h2>

                <?php
                if ($pageState == $state_EmptyInputFormat) {
                    echo "<p>Champ invalide</p>";
                }
                elseif ($pageState == $state_DuplicateIssue) echo "<p>Cet utilisateur a déjà ce statut d'affecté</p>";
                elseif ($pageState == $state_InvalidIssue) echo "<p>Cet statut ne peut pas être affecté</p>";
                elseif ($pageState == $state_success) echo "<p> Statut modifié! </p>";
                ?>
            </section>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Modifier le statut d'un utilisateur</h2>

                    <div>
                        <form action="modify_status.php" method="post">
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

                                    <select name="statut">
                                        <option> -- Choisissez le statut--</option>
                                        <?php foreach ($list_status as $statut) {
                                            ?>
                                            <option value="<?= htmlspecialchars($statut['nomStatut']) ?>">
                                                <?= htmlspecialchars($statut['nomStatut']) ?>
                                            </option>
                                            <?php
                                        }
                                        ?>
                                    </select>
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

        <div class="horizontal-placeholder"></div>

        <footer class="bg-color-bu"></footer>
    </body>
</html>

