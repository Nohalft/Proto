<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
session_start();
require "./utils/bdd_connect.php"; require "./utils/user_utils.php"; require "./utils/state_utils.php";
/** @var $bdd PDO */
//Page state for loading
$state_default = 0;
$state_EmptyInputFormat = 1;
$state_duplicateIssue = 2;
$state_success = 3;
$state_invalidValue = 4;

$pageState = $state_default;
$isLogIn = true;

if (!isset($_SESSION["username"])) {
    header("Location: auth.php");
    exit;
}
if (!isRoleId($bdd, $_SESSION["username"], "GRH")) {
    header("Location: index.php");
    exit;
}

if(isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST"){
    if(isset($_POST["nom_uti"])){
        $nom_utilisateur = trim($_POST["nom_statut"]);
        if ($nom_utilisateur == "") {
            $pageState = $state_EmptyInputFormat;
        }
        elseif (!prepareAndExecute($bdd,"SELECT Utilisateur FROM fichepersonnel WHERE Utilisateur = ?", [$nom_utilisateur])) {
            $pageState = $state_invalidValue;
        }
    }
    if(isset($_POST["nom_statut"])){
        $nom_statut = trim($_POST["nom_statut"]);
        if ($nom_statut == "") {
            $pageState = $state_EmptyInputFormat;
        }
        elseif (!prepareAndExecute($bdd,"SELECT nom FROM attribut WHERE nom = ? AND typeattribut = 'statut'", [$nom_statut])) {
            $pageState = $state_invalidValue;
        }
    }
    if(isset($_POST["nom_rattachement"])){
        $nom_rattachement = trim($_POST["nom_rattachement"]);
        if ($nom_rattachement == "") {
            $pageState = $state_EmptyInputFormat;
        }
        elseif (!prepareAndExecute($bdd,"SELECT nom FROM Structure WHERE nom = ?", [$nom_rattachement])) {
            $pageState = $state_invalidValue;
        }
    }
    if(isset($_POST["nom_quotite"])){
        $nom_quotite = trim($_POST["nom_quotite"]);
        if ($nom_quotite == "") {
            $pageState = $state_EmptyInputFormat;
        }
    }
    if(isset($_POST["date_debut"])){
        $date_debut = trim($_POST["date_debut"]);
        if ($date_debut == "") {
            $pageState = $state_EmptyInputFormat;
        }
    }

    if ($pageState = $state_default) {
        createUser($bdd, $nom_utilisateur, 'default', 'Prenom', 'Nom');
        addUserRole($bdd, $nom_utilisateur, 'Personnel');
        addUserStatus($bdd, $nom_utilisateur, $nom_statut);
        addUserRattachement($bdd, $nom_utilisateur, $nom_rattachement);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Edition de fiche personnel</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../css/style_site.css">
    </head>

    <body class="d-flex flex-column">
        <header class="d-flex flex-align-center">
            <a href="../php/index.php"><img src="../img/Logo_UPHF.png" alt="Logo UPHF" id="logo"></a>
        </header>

        <section id="main" class="d-flex flex-column">
            <h1>Edition de fiche personnel</h1>
            <form action="create_personal_file.php" method="post">
                <label>
                    Nom utilisateur:
                    <input type="text" name="nom_uti">
                </label><br>
                <label>
                    Statut:
                    <input type="text" name="nom_statut">
                </label><br>
                <label>
                    Rattachement:
                    <input type="text" name="nom_rattachement">
                </label><br>
                <label>
                    Quotité:
                    <input type="text" name="nom_quotite">
                </label><br>
                <label>
                    Date de début:
                    <input type="text" name="date_debut">
                </label><br>
                <button type="submit">Ajouter</button>
                <?php
                if ($isLogIn) {
                    if (isState($pageState, $state_EmptyInputFormat, $state_duplicateIssue)) echo "<p>Identifiant ou mot de passe incorrect</p>";
                }
                else {
                    if ($pageState == $state_EmptyInputFormat) {
                        echo "<p>Champ invalide</p>";
                    }
                    elseif ($pageState == $state_duplicateIssue) echo "<p>Fiche personnel déjà créée</p>";
                    elseif ($pageState == $state_success) echo "<p> Fiche personnel créée! </p>";
                }
                ?>
            </form>
        </section>

        <section id="menu" class="d-flex flex-align-center">
            <nav>
                <a class='page' href='../php/profile.php'>Profil</a>&nbsp;
            </nav>
        </section>

        <p class="placeholder"></p>

        <footer class="d-flex flex-align-center">
            <p class="placeholder"></p>
        </footer>
    </body>
</html>
