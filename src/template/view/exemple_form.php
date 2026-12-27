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
 * @var $bdd PDO The database connection.
 * @var $page_state integer The current state of the page.
 * @var $_PHP String Relative path to the PHP file.
 * <br><br>
 * Other variables:
 * @var $username string The user's id (its username).
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue
// ==================================================================================
?>
<!--suppress HtmlUnknownTarget -->
<form class="width-full" method="post" action="../pages.php">
    <div class="flex-main-column form-fields">
        <section class="bottom-splitter">
            <h3 class="mp-0">1 input on 1 row:</h3>

            <div>
                <label>
                    Input:
                    <input type="text" name="1Input1Row_input" value="Input" disabled>
                </label>
            </div>

            <div class="horizontal-placeholder"></div>
        </section>

        <div class="horizontal-placeholder"></div>

        <section class="bottom-splitter">
            <h3 class="mp-0">Multiple inputs on 1 row:</h3>

            <div class="flex-main-row">
                <label>
                    Input 1:
                    <input type="text" name="2Input1Row_input1" value="Input 1" disabled>
                </label>

                <div class="vertical-placeholder"></div>

                <label>
                    Input 2:
                    <input type="text" name="2Input1Row_input2" value="Input 2" disabled>
                </label>
            </div>

            <div class="horizontal-placeholder"></div>
        </section>
    </div>

    <div class="horizontal-placeholder"></div>

    <div class="d-flex">
        <div class="vertical-placeholder"></div>

        <button class="link-2" type="submit" name="formExemple">Submit</button>

        <div class="vertical-placeholder"></div>
    </div>
</form>
