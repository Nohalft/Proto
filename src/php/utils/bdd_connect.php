<?php
/**
 * Ne jamais push ce fichier, il sert à vous connecter à votre bdd locale.
 * (Sauf si une base générale est créée).<br>
 * Changez les valeurs pour qu'elles coïncident avec votre bdd.<br>
 * Pour y accèder, tapez "require bdd_connect.php" dans la balise php en haut de la page.<br>
 * Si votre ide ne détecte pas la variable $bdd, tapez en dessous du require "/¤¤ @var $bdd PDO¤/" (avec ¤ à remplacer avec *).
 */
$host = "localhost";
$port = 5432;
$dbname = "s301";
$user = "postgres";
$password = "SQL2noha";

try {
    $bdd = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $password);
    $bdd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}catch (PDOException $e){
    echo $e->getMessage();
    $bdd = null;
}
$GLOBALS['bdd'] = $bdd;

function prepareAndExecute(PDO $bdd, $query, $params = []): false|PDOStatement
{
    if (!$params) {
        return $bdd->query($query);
    }
    $prepare = $bdd->prepare($query);
    $prepare->execute($params);
    return $prepare;
}
