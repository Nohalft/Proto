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
 * @var $bilan array
 * @var $liste_entries array
 * @var $nb_per_status array
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Rough data used to define information used in the file.
$statusName= ["ok"     => "OK",
              "warning"=> "À vérifier",
              "error"  => "Erreur"];
$statusLvl = ["error"  => "Erreur",
              "warning"=> "Avertissement",
              "info"   => "Info"];
// ==================================================================================
?>
<!--suppress HtmlUnknownTarget -->
<?php if (!$preview) { ?>
    <!-- Étape 1 : choix du fichier -->
    <h2 class="txt-center margin-10 padding-0">Choisir un fichier .bib</h2>

    <p class="txt-center">
        Sélectionnez un fichier BibTeX (5 Mo maximum). Il sera d'abord analysé : vous verrez le contenu
        et les anomalies éventuelles avant de valider.
    </p>

    <form class="width-full" action="import.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <input type="hidden" name="action" value="make">

        <div class="flex-main-column form-fields">
            <div>
                <label>
                    Fichier .bib :
                    <input type="file" name="bib_file" accept=".bib" required>
                </label>
            </div>
        </div>

        <div class="horizontal-placeholder"></div>

        <div class="d-flex">
            <div class="vertical-placeholder"></div>

            <button class="link-2" type="submit" name="previsualiser">Prévisualiser</button>

            <div class="vertical-placeholder"></div>
        </div>
    </form>
<?php } else { ?>
    <!-- Étapes 2 et 3 : rapport d'anomalies et validation -->
    <?php if (count($preview["warnings"]) > 0) { ?>
        <h2 class="txt-center margin-10 padding-0">Anomalies dans le fichier</h2>

        <ul class="issues">
            <?php foreach ($preview["warnings"] as $anomalie) { ?>
                <li class="lvl-warning"><?= htmlspecialchars($anomalie) ?></li>
            <?php } ?>
        </ul>
    <?php } ?>

    <h2 class="txt-center margin-10 padding-0">Prévisualisation, anomalies et validation</h2>

    <p class="txt-center">
        Les entrées en <b>erreur</b> sont exclues de l'import. Les entrées <b>à vérifier</b> sont importables
        et cochées par défaut ; décochez celles que vous ne voulez pas importer.
        Les <b>co-auteurs</b> cochés seront invités par mail à confirmer leur participation.
    </p>

    <form class="width-full" action="import.php" method="post">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <input type="hidden" name="action" value="make">

        <div class="table-wrap">
            <table class="import">
                <thead>
                    <tr class="bg-color-mg txt-top">
                        <th><input type="checkbox" id="check-all" checked title="Tout cocher / décocher"></th>
                        <th>Ligne</th>
                        <th>Statut</th>
                        <th>Type</th>
                        <th>Clé</th>
                        <th>Titre</th>
                        <th>Année</th>
                        <th>Auteurs</th>
                        <th>Co-auteurs du laboratoire</th>
                        <th>DOI</th>
                        <th>Anomalies</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($liste_entries as $index => $entry) {
                        $title = $entry["fields"]["title"]  ?? "";
                        $year  = $entry["fields"]["year"]   ?? "";
                        $author= $entry["fields"]["author"] ?? "";
                        $doi   = $entry["fields"]["doi"]    ?? ""; ?>
                        <tr class="row-<?=$entry["status"]?> bg-color-wh txt-top">
                            <td>
                                <label>
                                    <input type="checkbox" class="row-check" name="selected[]" value="<?= $index ?>"
                                            <?= $entry["status"] == "error" ? "disabled" : "checked" ?>>
                                </label>
                            </td>
                            <td><?= $entry["ligne"] ?></td>
                            <td><span class="badge badge-<?= $entry["status"] ?>"><?= $statusName[$entry["status"]] ?></span></td>
                            <td><?= htmlspecialchars($entry["type"]) ?></td>
                            <td><?= htmlspecialchars($entry["cle"]) ?></td>
                            <td title="<?= htmlspecialchars($title) ?>"><?= htmlspecialchars(shorten($title, 90)) ?></td>
                            <td><?= htmlspecialchars($year) ?></td>
                            <td title="<?= htmlspecialchars($author) ?>"><?= htmlspecialchars(shorten($author, 60)) ?></td>
                            <td>
                                <?php if ($entry["status"] == "error" || count($entry["coauteurs"]) == 0) {
                                    echo "—";
                                } else {
                                    foreach ($entry["coauteurs"] as $coauteur) { ?>
                                        <label>
                                            <input type="checkbox" name="coauteurs[<?= $index ?>][]" value="<?= htmlspecialchars($coauteur["utilisateur"]) ?>"
                                                    <?= $coauteur["precision"] == "complet" ? "checked" : "" ?>>
                                            <?= htmlspecialchars($coauteur["prenom"] . " " . $coauteur["nom"]) ?>
                                        </label><br>
                                    <?php }
                                } ?>
                            </td>
                            <td><?= htmlspecialchars(shorten($doi, 40)) ?></td>
                            <td class="bg-color-wh padding-l-25">
                                <ul class="margin-0 padding-r-10">
                                    <?php foreach ($entry["issues"] as [$niveau, $message]) { ?>
                                        <li class="lvl-<?= $niveau ?>"><?= $statusLvl[$niveau] ?> : <?= htmlspecialchars($message) ?></li>
                                    <?php } ?>
                                </ul>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <div class="horizontal-placeholder"></div>

        <div class="d-flex">
            <div class="vertical-placeholder"></div>

            <button class="link-2" type="submit" name="valider">Valider l'import</button>

            <div class="vertical-placeholder"></div>

            <button class="link-2" type="submit" name="abandonner">Abandonner</button>

            <div class="vertical-placeholder"></div>
        </div>
    </form>

    <script>
        // La case de l'en-tête coche ou décoche toutes les entrées importables
        document.getElementById("check-all").addEventListener("change", function () {
            for (const box of document.querySelectorAll(".row-check:not(:disabled)")) {
                box.checked = this.checked;
            }
        });
    </script>
<?php } ?>