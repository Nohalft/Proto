<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// This is a template for regular a model file.
// ==================================================================================
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 * @var $_PHP String Relative path to the PHP file.
 */
// ==================================================================================

/**
 * Get the hashed password of a User.
 * @param PDO $bdd The connection to the database.
 * @param string $userid The User's ID.
 * @return string|null The hashed password, null if the User doesn't exist.
 */
function getUserHashedPassword(PDO $bdd, string $userid): ?string
{
    $hash = prepareAndExecute($bdd, "SELECT mdp FROM fichepersonnel WHERE utilisateur = ?", [$userid])->fetchColumn();
    return $hash === false ? null : $hash;
}


//Page preload logic
if (($_SERVER["REQUEST_METHOD"]??"") == "POST") {
    //Authentification logic (if user and password exist and not empty)
    $username = trim($_POST["username"]??"");
    $password = trim($_POST["password"]??"");

    // Le mdp hasher de l’utilisateur.
    $hashedPassword = getUserHashedPassword($bdd, $username);

    if ($username && $password && $hashedPassword) {
        //Existing account
        if (userActivated($bdd, $username) && password_verify($password, $hashedPassword)) {
            session_regenerate_id(true);
            $_SESSION["username"] = $username;
            setCookie("username", $username, time() + (86400 * 30), "./");

            header("Location: ../index.php");
            exit;
        } else $incorrect = true;
    } else $incorrect = true;
}
// ==================================================================================