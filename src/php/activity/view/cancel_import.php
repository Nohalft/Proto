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
 * @var $csrf string
 * @var $preview array
 * @var $imports array
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue
// ==================================================================================
?>
<!--suppress HtmlUnknownTarget -->
<h2 class="txt-center">Annuler un import</h2>

<?php if (count($imports) == 0 && !$preview) { ?>
    <p class="txt-center">Vous n'avez encore validé aucun import.</p>
<?php } else { ?>
    <p class="txt-center">
        Annuler un import retire ses publications de votre dossier et de celui des co-auteurs qu'il a ajoutés.
        Celles qu'un co-auteur a importées lui-même restent dans le sien.
    </p>

    <form class="width-full" action="import.php" method="post">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <input type="hidden" name="action" value="cancel">

        <div class="table-wrap">
            <table class="import">
                <thead>
                <tr class="bg-color-mg">
                    <th>Fichier</th>
                    <th>Validé le</th>
                    <th>Publications</th>
                    <th>État</th>
                    <th>Action</th>
                </tr>
                </thead>

                <tbody>
                <?php if ($preview) { ?>
                    <tr class="bg-color-wh">
                        <td><?= htmlspecialchars($preview["filename"]) ?></td>
                        <td>—</td>
                        <td>—</td>
                        <td><span class="badge badge-warning">Non validé</span></td>
                        <td>
                            <button class="link-2" type="submit" name="annuler_non_valide">Annuler l'import</button>
                        </td>
                    </tr>
                <?php } ?>

                <?php foreach ($imports as $import) { ?>
                    <tr class="bg-color-wh">
                        <td><?= htmlspecialchars($import["fichier"]) ?></td>
                        <td><?= $import["date_import"] ?></td>
                        <td><?= $import["nbpublications"] ?></td>
                        <?php if ($import["date_annulation"] == null) { ?>
                            <td><span class="badge badge-ok">Validé</span></td>
                            <td>
                                <button class="link-2" type="submit" name="annuler_import" value="<?= $import["idlot"] ?>"
                                        onclick="return confirm('Annuler cet import ?');">Annuler l'import</button>
                            </td>
                        <?php } else { ?>
                            <td><span class="badge badge-error">Annulé</span></td>
                            <td>Annulé le <?= $import["date_annulation"] ?></td>
                        <?php } ?>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </form>
<?php } ?>