<?php
// ==================================================================================
// This is a shortcut fill to display the same header on every pages.
// ==================================================================================
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $_PHP string Relative path to the PHP file.
 * <br><br>
 * Other variables:
 * @var $username string The user's id (its username).
 */

$connected = isset($_SESSION['username'])
// ==================================================================================
?>
<!--suppress HtmlUnknownTarget -->
<header class="bg-color-bu flex-main-row">
    <div class="d-flex flex-left width-quarter padding-10">
        <?php if ($connected) { ?>
            <a class="link-1" href="<?=$_PHP . "profile.php"?>">Profile</a>
        <?php } ?>
    </div>

    <div class="d-flex flex-center width-half">
        <a href="<?=$_PHP . "index.php"?>"><img src="<?=$_PHP . "../img/Logo_UPHF.png"?>" alt="Logo UPHF" id="logo"></a>
    </div>

    <div class="d-flex flex-right width-quarter padding-10">
        <?php if ($connected) { ?>
            <a class="link-1" href="<?=$_PHP . "auth/model/logout.php"?>">Se déconnecter</a>
        <?php } ?>
    </div>
</header>