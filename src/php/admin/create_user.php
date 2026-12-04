<?php
session_start();
$_SESSION["__auth__"] = "../";
require_once __DIR__ . "/../auth/check.php";

require_once "../utils/bdd_connect.php"; /**@var $bdd PDO*/
if (!hasPermission($bdd, $_SESSION["username"], 101)) {
    header("Location: panel.php");
}

$creationAttempt = false;
$firstname = "";
$lastname = "";
$id = "";
$password = "";
if (($_SERVER["REQUEST_METHOD"]??"") === "POST") {
    $creationAttempt = true;
    $firstname = $_POST["first_name"]??"";
    $lastname = $_POST["last_name"]??"";


    $firstname = trim($firstname);
    $lastname = trim($lastname);
    $t = Transliterator::create('Any-Latin; Latin-ASCII; Lower(); [^a-z0-9_] Remove');
    $idFn = trim(preg_replace('/_+/', '_',  $t->transliterate(preg_replace('/[^\p{L}\p{N}_]+/u', '_', $firstname))), '_');
    $idLn = trim(preg_replace('/_+/', '_',  $t->transliterate(preg_replace('/[^\p{L}\p{N}_]+/u', '_', $lastname))), '_');

    if ($idFn && $idLn) {
        require_once "../utils/general_utils.php";
        require_once "../utils/bdd_connect.php";
        /**@var $bdd PDO*/

        $password = generatePassword();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $id = $idFn . "." . $idLn;
        $actualId = $id;
        $n = 1;

        //Save id as firstname.lastnameX where X is a number from 2 to positive integer limit if the user id already exist
        while (true) {
            try {
                // Création d’un utilisateur.
                prepareAndExecute($bdd,
                            "INSERT INTO fichepersonnel (utilisateur, mdp, nom, prenom, actif)
                                   VALUES (:id, :mdp, :ln, :fn, FALSE);",
                                  ["id"=>$actualId, "mdp"=>$hash, "ln"=>$lastname, "fn"=>$firstname]);
                $_SESSION["creation_id"] = $actualId;
                $_SESSION["creation_pw"] = $password;
                header("Location: " . $_SERVER["PHP_SELF"]);
                exit;
            }catch (PDOException $e) {
                $n++;
                $actualId = $id . $n;
            }
        }
    }
}else if (($_SERVER["REQUEST_METHOD"]??"") === "GET") {
    $id = $_SESSION["creation_id"]??"";
    $password = $_SESSION["creation_pw"]??"";
    $creationAttempt = $id || $password;
    unset($_SESSION["creation_id"]);
    unset($_SESSION["creation_pw"]);
}

?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Titre</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <?php include "../utils/main_header.html"; ?>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <section id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <nav  class="bg-color-lg d-flex flex-left flex-column">
                    <h2 class="txt-center">Navigation</h2>
                    <a class="link-1 txt-color-bk" href="./panel.php">Retour au panneau</a>
                    <?php if ($creationAttempt && $id && $password) {
                        echo "<div class='horizontal-placeholder'></div><a class='link-1 txt-color-bk' href='../personal_profile/view.php?viewing=". $id ."'>Voir la fiche</a>";
                    }?>
                </nav>
                <section class="bg-color-lg d-flex flex-left flex-column">
                    <h2 class="txt-center">Informations</h2>
                    <?php if ($creationAttempt) {
                        if ($password && $id) {
                            echo "<h4>Nouveau compte :</h4>";
                            echo "Identifiant : " . htmlspecialchars($id) . "<br>";
                            echo "Mot de passe : " . htmlspecialchars($password);
                        }else {
                            echo "<h4>Nom ou prénom invalide</h4>";
                        }
                    }?>
                </section>

                <div class="horizontal-placeholder"></div>
            </section>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column flex-1 display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                    <h2 class="txt-center">Création de compte</h2>

                    <form method="post" action="create_user.php">
                        <div class="d-flex flex-center flex-row">
                            <div>
                                <label>
                                    Nom
                                    <input type="text" name="last_name" required value="<?=$lastname?>">
                                </label>
                            </div>

                            <div class="vertical-placeholder"></div>

                            <div>
                                <label>
                                    Prénom
                                    <input type="text" name="first_name" required value="<?=$firstname?>">
                                </label>
                            </div>
                        </div>
                        <div class="d-flex flex-center flex-row">
                            <button type="submit">Créer le compte</button>
                        </div>
                    </form>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include "../utils/main_footer.html"; ?>
    </body>
</html>

