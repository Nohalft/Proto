<?php
session_start();
$_SESSION["__auth__"] = "../";
require_once __DIR__ . "/../auth/check.php";

require_once "../utils/bdd_connect.php"; require_once "../utils/user_utils.php"; require_once "../utils/search.php";
/** @var $bdd PDO */

if (!hasPermission($bdd, $_SESSION["username"], 301)) {
    header("Location: ../index.php");
    exit;
}

// L’identifiant de l’utilisateur, son nom et son prenom.
$users = $bdd->query("SELECT utilisateur, nom, prenom FROM fichepersonnel")->fetchAll();
$selected = $_COOKIE["user_select"]??"";
if (($_SERVER["REQUEST_METHOD"]??"") == "GET") {
    if (isset($_GET["void"])) {
        $selected = "";
        //setcookie("user_select", "", time() - 3600, "/");
        setcookie("user_select", "", ["expires" => time() - 3600, "path" => "/", "httponly" => true]);
    }
    else if (isset($_GET["search"])) {
        $selected = $_GET["search"];
        //setcookie("user_select", $selected, time() + (86400 * 30), "/");
        setcookie("user_select", $selected, ["expires" => time() + (86400 * 30), "path" => "/", "httponly" => true]);
    }
}
if ($selected) {
    $users = search($users, $selected, fn($v)=>$v["nom"].$v["prenom"]);
}
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Selection d'utilisateur</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <?php include "../utils/main_header.html"; ?>

        <h1 class="txt-center">Chercher un utilisateur</h1>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>

                <a class='link-1 txt-color-bk' href='./panel.php'>Retour au panneau</a>
            </nav>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column flex-1 display">
                <article class="bg-color-lg d-flex flex-center flex-column sub-display">

                    <div class="horizontal-placeholder"></div>

                    <div>
                        <form action="./user_select.php" method="get">
                            <label>
                                <input type="text" name="search" value="<?=$selected?>">
                                <button type="submit">Rechercher</button>
                                <?=$selected ? "<button type='submit' name='void' value='1'>Fermer</button>":""?>
                            </label>
                        </form>
                    </div>
                    <?php
                    echo "<ul>";
                    foreach ($users as $u) {
                        echo "<li><a href=../personal_profile/view.php?viewing=" . $u["utilisateur"] . ">" . hsc($u["nom"]) . " " . hsc($u["prenom"]) . "</a></li>";
                    }
                    echo "</ul>"
                    ?>

                    <div class="horizontal-placeholder"></div>
                </article>
            </section>

            <div class="vertical-placeholder"></div>
        </section>

        <?php include "../utils/main_footer.html"; ?>
    </body>
</html>

