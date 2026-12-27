<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
session_start();
require "../utils/bdd_connect.php"; require "../utils/state_utils.php";
require "../utils/user_utils.php";  require "../utils/update_utils.php";
/** @var $bdd PDO */
//Page state for loading
$state_default = 0;
$state_EmptyInputFormat = 1;//Un champ non renseigné dans le formulaire
$state_DuplicateIssue= 2;//Le quotite est déjà affecté à l'utilisateur
$state_InvalidIssue = 3;//Le quotite ne peut pas être affecté à l'utilisateur
$state_success = 4;//L'activité est déclaré et ajouter dans la base de données

$username = $_SESSION["username"];
$pageState = $state_default;

$list_users = getUsersIDs($bdd);
$quotite = prepareAndExecute($bdd, 'SELECT quotite FROM historiquequotite WHERE utilisateur = ?', [$username]) -> fetchall();

if(isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST['update_quotite']) && isset($_POST['utilisateur'])){
        $update_quotite = $_POST['update_quotite'];
        $user = $_POST['utilisateur'];
        if($update_quotite = "" || $user == ""){
            $pageState = $state_EmptyInputFormat;
        }
        else{
            if($update_quotite == $quotite){
                $pageState = $state_DuplicateIssue;
            }
            else{
                $update = prepareAndExecute($bdd, "UPDATE historiquequotite SET quotite = ? WHERE utilisateur = ?", [$update_quotite, $user]);
                $pageState = $state_success;
            }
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
        <?php include "../utils/main_header.html"; ?>

        <h1 class="txt-center">Modifier le quotite d'un utilisateur</h1>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <section id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Information</h2>

                <?php
                if ($pageState == $state_EmptyInputFormat) {
                    echo "<p>Champ invalide</p>";
                }
                elseif ($pageState == $state_DuplicateIssue) echo "<p>Cet utilisateur a déjà ce quotite affecté</p>";
                elseif ($pageState == $state_InvalidIssue) echo "<p>Ce quotite ne peut pas être affecté</p>";
                elseif ($pageState == $state_success) echo "<p> Quotite modifié! </p>";
                ?>
            </section>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Modifier le quotite d'un utilisateur</h2>

                    <div>
                        <form action="modify_quotite.php" method="post">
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
                                </label>
                            </div>
                            <div>
                                <label>
                                    Modification:
                                    <input type="text" name="update_quotite">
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
