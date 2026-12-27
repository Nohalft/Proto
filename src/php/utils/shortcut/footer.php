<?php
// ==================================================================================
// This is a shortcut fill to display the same footer on every pages.
// ==================================================================================
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// ==================================================================================
?>
<div class="horizontal-placeholder"></div>

<footer class="bg-color-bu"></footer>