<?php
// ==================================================================================
// Page for user creation.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/model/check.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/activity_utils.php";
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

if (!hasPermission($bdd, $_SESSION["username"], 101)) {
    header("Location: panel.php");
}

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue
$page_state    = $state_default;

// Placeholders
$creationAttempt = false;
$firstname= "";
$lastname = "";
$id       = "";
$password = "";
// ==================================================================================

if (($_SERVER["REQUEST_METHOD"]??"") === "POST") {
    $creationAttempt = true;
    $firstname= $_POST["first_name"]??"";
    $lastname = $_POST["last_name"]??"";


    $firstname= trim($firstname);
    $lastname = trim($lastname);
    $t    = Transliterator::create('Any-Latin; Latin-ASCII; Lower(); [^a-z0-9_] Remove');
    $idFn = trim(preg_replace('/_+/', '_',  $t->transliterate(preg_replace('/[^\p{L}\p{N}_]+/u', '_', $firstname))), '_');
    $idLn = trim(preg_replace('/_+/', '_',  $t->transliterate(preg_replace('/[^\p{L}\p{N}_]+/u', '_', $lastname))), '_');

    if ($idFn && $idLn) {
        $password= generatePassword();
        $hash    = password_hash($password, PASSWORD_DEFAULT);
        $id      = $idFn . "." . $idLn;
        $actualId= $id;
        $n       = 1;

        //Save id as firstname.lastnameX where X is a number from 2 to positive integer limit if the user id already exist
        while (true) {
            try {
                // Création d’un utilisateur.
                createUser($bdd, $actualId, $hash, $lastname, $firstname);
                $_SESSION["creation_id"] = $actualId;
                $_SESSION["creation_pw"] = $password;
                header("Location: " . $_SERVER["PHP_SELF"]);
                exit;
            } catch (PDOException $e) {
                // Seul un identifiant déjà utilisé (violation d'unicité) justifie un nouvel essai
                if ($e->getCode() !== "23505") throw $e;
                $n++;
                $actualId = $id . $n;
            }
        }
    }
} else if (($_SERVER["REQUEST_METHOD"]??"") === "GET") {
    $id = $_SESSION["creation_id"]??"";
    $password = $_SESSION["creation_pw"]??"";
    $creationAttempt = $id || $password;
    unset($_SESSION["creation_id"]);
    unset($_SESSION["creation_pw"]);
}
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Création d'utilisateurs</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>

        <section id="main" class="flex-main-row">
            <div class="vertical-placeholder"></div>

            <section id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <nav class="d-flex flex-left flex-column">
                    <h2 class="txt-center">Navigation</h2>

                    <a class="link-1" href="./panel.php">Retour au panneau</a>
                    <?php if ($creationAttempt && $id && $password) { ?>
                        <div class='horizontal-placeholder'></div>
                        <a class='link-1' href='../personal_profile/view.php?viewing=". $id ."'>Voir la fiche</a>;
                    <?php } ?>
                </nav>

                <section class="d-flex flex-left flex-column">
                    <h2 class="txt-center">Informations</h2>
                    <?php if ($creationAttempt) {
                        if ($password && $id) { ?>
                            <h4>Nouveau compte :</h4>
                            Identifiant :  <?=htmlspecialchars($id)?>
                            Mot de passe : <?=htmlspecialchars($password)?>
                        <?php } else { ?>
                            <h4>Nom ou prénom invalide</h4>
                        <?php }
                    } ?>
                </section>

                <div class="horizontal-placeholder"></div>
            </section>

            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2 class="txt-center">Création de compte</h2>

                    <form class="width-full" method="post" action="create_user.php">
                        <div class="flex-main-column form-fields">
                            <div class="flex-main-row">
                                <label>
                                    Nom
                                    <input type="text" name="last_name" required value="<?=$lastname?>">
                                </label>

                                <div class="vertical-placeholder"></div>

                                <label>
                                    Prénom
                                    <input type="text" name="first_name" required value="<?=$firstname?>">
                                </label>
                            </div>
                        </div>

                        <div class="horizontal-placeholder"></div>

                        <div class="d-flex">
                            <div class="vertical-placeholder"></div>

                            <button class="link-2" type="submit">Créer le compte</button>

                            <div class="vertical-placeholder"></div>
                        </div>
                    </form>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>

