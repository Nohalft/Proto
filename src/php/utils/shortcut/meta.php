<?php
// ==================================================================================
// This is a shortcut fill to use the same CSS file on every pages.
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
 */
// ==================================================================================
?>
<meta charset="UTF-8">
<link rel="stylesheet" type="text/css" href="<?=$_PHP . "../css/main_style/main.css"?>">
<link rel="stylesheet" type="text/css" href="<?=$_PHP . "../css/main_style/basic_class.css"?>">
<link rel="stylesheet" type="text/css" href="<?=$_PHP . "../css/main_style/advanced_class.css"?>">
<link rel="stylesheet" type="text/css" href="<?=$_PHP . "../css/main_style/id.css"?>">