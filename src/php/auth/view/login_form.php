<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// This is a template for regular a view file.
// ==================================================================================
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $_PHP String Relative path to the PHP file.
 * <br><br>
 * Other variables:
 * @var $username string The user's id (its username).
 * @var $incorrect false
 */
// ==================================================================================
?>
<!--suppress HtmlUnknownTarget -->
<form class="width-full padding-25" action="login.php" method="post">
    <div class="flex-main-column form-fields">
        <h3 class>
            <span>Entrez votre identifiant et votre mot de passe.</span>
        </h3>

        <div>
            <label class="login-form">
                Identifiant :
                <input id="username" type="text" name="username" required value="<?=$username?>">
            </label>

            <label class="login-form">
                Mot de passe :
                <input id="password" type="password" name="password" required>
            </label>
        </div>
    </div>

    <div class="horizontal-placeholder"></div>

    <div class="d-flex">
        <div class="vertical-placeholder"></div>

        <button class="link-2" type="submit">Se connecter</button>

        <div class="vertical-placeholder"></div>
    </div><br>

    <div class="horizontal-placeholder"></div>

    <?php
    if ($incorrect) echo "Identifiant ou mot de passe incorrect";
    ?>
</form>
