<?php
/**
 * Page d'import de publications depuis un fichier .bib (BibTeX).
 *
 * À placer dans src/php/admin/ (même dossier que create_user.php).
 * Le fichier envoyé n'est JAMAIS stocké : on lit son contenu depuis le fichier
 * temporaire de PHP, on l'analyse, puis on insère les entrées dans la table
 * ImportPublication. PHP supprime lui-même le fichier temporaire en fin de requête.
 */
session_start();
$_SESSION["__auth__"] = "../";
require_once __DIR__ . "/../auth/check.php";

require_once "../utils/bdd_connect.php"; require_once "../utils/user_utils.php";
/** @var $bdd PDO */

// Même droit que le panneau admin ("Accéder à des fonctions admin")
if (!hasPermission($bdd, $_SESSION["username"], 301)) {
    header("Location: ../index.php");
    exit;
}

const MAX_BIB_SIZE = 5 * 1024 * 1024; // 5 Mo
// Colonnes de ImportPublication alimentées par les lignes du .bib
const BIB_FIELDS = ["title", "journal", "volume", "pages", "year", "issn", "doi", "url", "author", "keywords", "abstract"];
// Types BibTeX qui ne sont pas des publications
const BIB_IGNORED_TYPES = ["comment", "string", "preamble"];

/**
 * Lit une valeur délimitée par des accolades, en gérant l'imbrication.
 * @param string $s Le texte complet.
 * @param int $pos Position de l'accolade ouvrante (modifiée : position après l'accolade fermante).
 * @return string|null Le contenu entre les accolades, null si l'accolade n'est jamais refermée.
 */
function readBraced(string $s, int &$pos): ?string
{// TODO: Déplacer dans un fichier technique.
    $len = strlen($s);
    $depth = 0;
    $start = $pos + 1;
    for ($i = $pos; $i < $len; $i++) {
        $c = $s[$i];
        if ($c === "\\") { $i++; continue; }           // \{ et \} ne comptent pas
        if ($c === "{") $depth++;
        elseif ($c === "}") {
            $depth--;
            if ($depth === 0) {
                $pos = $i + 1;
                return substr($s, $start, $i - $start);
            }
        }
    }
    return null;
}

/**
 * Nettoie une valeur : retire les accolades de mise en forme et les retours à la ligne.
 */
function cleanBibValue(string $v): string
{// TODO: Déplacer dans un fichier technique.
    $v = preg_replace('/\s+/u', ' ', $v);
    $v = str_replace(["{", "}"], "", $v);
    return trim($v);
}

/**
 * Analyse le contenu d'un fichier .bib.
 * @param string $content Le contenu du fichier (UTF-8).
 * @return array Liste d'entrées : ["type"=>, "cle"=>, "fields"=>[nom => valeur]].
 */
function parseBib(string $content): array
{// TODO: Déplacer dans un fichier technique.
    $entries = [];
    $pos = 0;
    $len = strlen($content);

    while ($pos < $len && preg_match('/@\s*([A-Za-z]+)\s*\{/', $content, $m, PREG_OFFSET_CAPTURE, $pos)) {
        $type = strtolower($m[1][0]);
        $bracePos = $m[0][1] + strlen($m[0][0]) - 1;      // position du "{"
        $end = $bracePos;
        $body = readBraced($content, $end);
        if ($body === null) break;                        // entrée non terminée : on arrête
        $pos = $end;

        if (in_array($type, BIB_IGNORED_TYPES, true)) continue;

        // Clé = tout ce qui précède la première virgule
        $comma = strpos($body, ",");
        if ($comma === false) continue;
        $cle = trim(substr($body, 0, $comma));
        $rest = substr($body, $comma + 1);

        // Champs : nom = {valeur} | "valeur" | nombre
        $fields = [];
        $i = 0;
        $n = strlen($rest);
        while ($i < $n) {
            if (!preg_match('/\G[\s,]*([A-Za-z][A-Za-z0-9_\-]*)\s*=\s*/', $rest, $fm, 0, $i)) break;
            $name = strtolower($fm[1]);
            $i += strlen($fm[0]);
            if ($i >= $n) break;

            if ($rest[$i] === "{") {
                $value = readBraced($rest, $i);
                if ($value === null) break;
            } elseif ($rest[$i] === '"') {
                $j = $i + 1;
                $depth = 0;
                while ($j < $n && !($rest[$j] === '"' && $depth === 0)) {
                    if ($rest[$j] === "\\") $j++;
                    elseif ($rest[$j] === "{") $depth++;
                    elseif ($rest[$j] === "}") $depth--;
                    $j++;
                }
                $value = substr($rest, $i + 1, $j - $i - 1);
                $i = $j + 1;
            } else {
                $j = strcspn($rest, ",", $i) + $i;
                $value = trim(substr($rest, $i, $j - $i));
                $i = $j;
            }
            $fields[$name] = cleanBibValue($value);
        }

        $entries[] = ["type" => $type, "cle" => $cle, "fields" => $fields];
    }
    return $entries;
}

/**
 * Importe les entrées dans ImportPublication.
 * @return array Statistiques : inserted, duplicates, errors (liste de messages).
 */
function importEntries(PDO $bdd, array $entries): array
{// TODO: Déplacer dans un fichier technique.
    $result = ["inserted" => 0, "duplicates" => 0, "errors" => []];

    $sql = "INSERT INTO ImportPublication (typeEntree, cle, title, journal, volume, pages, year, issn, doi, url, author, keywords, abstract)
            VALUES (:type, :cle, :title, :journal, :volume, :pages, :year, :issn, :doi, :url, :author, :keywords, :abstract)
            ON CONFLICT (doi) DO NOTHING";
    $insert = $bdd->prepare($sql);
    // Sans DOI, la contrainte UNIQUE ne protège pas : on rapproche sur la clé et le titre
    $existsNoDoi = $bdd->prepare("SELECT 1 FROM ImportPublication WHERE doi IS NULL AND cle = :cle AND title = :title");

    $bdd->beginTransaction();
    try {
        foreach ($entries as $entry) {
            $f = $entry["fields"];
            $label = $entry["cle"] !== "" ? $entry["cle"] : "(sans clé)";

            if (($f["title"] ?? "") === "" || $entry["cle"] === "") {
                $result["errors"][] = "$label : titre ou clé manquant, entrée ignorée.";
                continue;
            }

            $year = null;
            if (isset($f["year"]) && preg_match('/\d{4}/', $f["year"], $ym)) {
                $year = (int)$ym[0];
            }
            $doi = ($f["doi"] ?? "") !== "" ? $f["doi"] : null;

            if ($doi === null) {
                $existsNoDoi->execute(["cle" => $entry["cle"], "title" => $f["title"]]);
                if ($existsNoDoi->fetchColumn()) {
                    $result["duplicates"]++;
                    continue;
                }
            }

            $insert->execute([
                    "type"     => $entry["type"],
                    "cle"      => $entry["cle"],
                    "title"    => $f["title"],
                    "journal"  => ($f["journal"] ?? "") ?: null,
                    "volume"   => ($f["volume"] ?? "") ?: null,
                    "pages"    => ($f["pages"] ?? "") ?: null,
                    "year"     => $year,
                    "issn"     => ($f["issn"] ?? "") ?: null,
                    "doi"      => $doi,
                    "url"      => ($f["url"] ?? "") ?: null,
                    "author"   => ($f["author"] ?? "") ?: null,
                    "keywords" => ($f["keywords"] ?? "") ?: null,
                    "abstract" => ($f["abstract"] ?? "") ?: null,
            ]);

            if ($insert->rowCount() > 0) $result["inserted"]++;
            else $result["duplicates"]++;
        }
        $bdd->commit();
    } catch (PDOException $e) {
        $bdd->rollBack();
        $result["inserted"] = 0;
        $result["errors"][] = "Erreur base de données, aucune entrée n'a été importée.";
    }
    return $result;
}

// ---------------------------------------------------------------------
// Traitement du formulaire (Post/Redirect/Get : le résultat passe par la session)
// ---------------------------------------------------------------------
if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    $report = ["ok" => false, "message" => "", "inserted" => 0, "duplicates" => 0, "found" => 0, "errors" => []];
    $file = $_FILES["bib_file"] ?? null;

    if ($file === null || $file["error"] === UPLOAD_ERR_NO_FILE) {
        $report["message"] = "Aucun fichier sélectionné.";
    } elseif ($file["error"] !== UPLOAD_ERR_OK) {
        $report["message"] = "Le fichier n'a pas pu être envoyé (code " . (int)$file["error"] . ").";
    } elseif (strtolower(pathinfo($file["name"], PATHINFO_EXTENSION)) !== "bib") {
        $report["message"] = "Le fichier doit avoir l'extension .bib.";
    } elseif ($file["size"] > MAX_BIB_SIZE) {
        $report["message"] = "Le fichier dépasse 5 Mo.";
    } elseif (!is_uploaded_file($file["tmp_name"])) {
        $report["message"] = "Envoi de fichier invalide.";
    } else {
        // On ne lit que le contenu : le fichier n'est ni déplacé ni copié.
        $content = file_get_contents($file["tmp_name"]);
        $content = preg_replace('/^\xEF\xBB\xBF/', "", $content);          // retire un éventuel BOM
        // Pas de mbstring requis : un texte est de l'UTF-8 valide si le motif /u l'accepte.
        if (preg_match('//u', $content) !== 1) {
            // Sinon on le considère comme de l'ISO-8859-1 (Latin-1) et on le convertit octet par octet.
            $content = preg_replace_callback('/[\x80-\xFF]/', function ($m) {
                $b = ord($m[0]);
                return $b < 0xC0 ? "\xC2" . chr($b) : "\xC3" . chr($b - 64);
            }, $content);
        }

        $entries = parseBib($content);
        $report["found"] = count($entries);

        if ($report["found"] === 0) {
            $report["message"] = "Aucune entrée BibTeX n'a été trouvée dans ce fichier.";
        } else {
            $res = importEntries($bdd, $entries);
            $report["ok"] = $res["inserted"] > 0 || ($res["duplicates"] > 0 && !$res["errors"]);
            $report["inserted"] = $res["inserted"];
            $report["duplicates"] = $res["duplicates"];
            $report["errors"] = $res["errors"];
        }
    }

    $_SESSION["import_report"] = $report;
    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

$report = $_SESSION["import_report"] ?? null;
unset($_SESSION["import_report"]);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Import de publications</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
</head>

<body class="bg-color-wh d-flex flex-1 flex-column">
<?php include "../utils/main_header.html"; ?>

<h1 class="txt-center">Import de publications</h1>

<section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
    <div class="horizontal-placeholder"></div>
    <div class="vertical-placeholder"></div>

    <section id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
        <nav class="bg-color-lg d-flex flex-left flex-column">
            <h2 class="txt-center">Navigation</h2>
            <a class="link-1 txt-color-bk" href="../admin/panel.php">Retour au panneau</a>
        </nav>

        <section class="bg-color-lg d-flex flex-left flex-column">
            <h2 class="txt-center">Résultat</h2>
            <?php if ($report !== null) {
                if ($report["message"] !== "") {
                    echo "<h4>" . htmlspecialchars($report["message"]) . "</h4>";
                } else {
                    echo "<h4>" . ($report["errors"] ? "Import terminé avec des erreurs" : "Import terminé") . "</h4>";
                    echo "Entrées trouvées : " . (int)$report["found"] . "<br>";
                    echo "Importées : " . (int)$report["inserted"] . "<br>";
                    echo "Déjà présentes (ignorées) : " . (int)$report["duplicates"] . "<br>";
                    foreach ($report["errors"] as $err) {
                        echo "<br>" . htmlspecialchars($err);
                    }
                }
            } else {
                echo "<p class='margin-0'>Aucun import effectué.</p>";
            } ?>
        </section>

        <div class="horizontal-placeholder"></div>
    </section>

    <div class="vertical-placeholder"></div>

    <section class="bg-color-wh d-flex flex-center flex-column flex-1 display">
        <article class="bg-color-lg d-flex flex-center flex-column sub-display">
            <h2 class="txt-center margin-0">Importer un fichier .bib</h2>

            <p class="txt-center">
                Sélectionnez un fichier BibTeX (5 Mo maximum).
            </p>

            <form method="post" action="import_publication.php" enctype="multipart/form-data">
                <div class="d-flex flex-center flex-row">
                    <label>
                        Fichier .bib
                        <input type="file" name="bib_file" accept=".bib" required>
                    </label>
                </div>
                <div class="horizontal-placeholder"></div>
                <div class="d-flex flex-center flex-row">
                    <button type="submit">Importer</button>
                </div>
            </form>

            <div class="horizontal-placeholder"></div>
        </article>
    </section>

    <div class="vertical-placeholder"></div>
</section>

<?php include "../utils/main_footer.html"; ?>
</body>
</html>