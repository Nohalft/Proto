<?php
/**
 * Fichier technique de l'import de publications : lecture d'un fichier .bib (BibTeX), rapport d'anomalies
 * et requêtes SQL sur la table ImportPublication.
 * Utilisé par activity/import_publication.php.
 */
require_once __DIR__ . "/bdd_connect.php";

const MAX_BIB_SIZE = 5 * 1024 * 1024; // 5 Mo
const MAX_ENTRIES = 2000;             // limite de la prévisualisation
// Colonnes de ImportPublication alimentées par les lignes du .bib
const BIB_FIELDS = ["title", "journal", "volume", "pages", "year", "issn", "doi", "url", "author", "keywords", "abstract"];
// Types BibTeX qui ne sont pas des publications
const BIB_IGNORED_TYPES = ["comment", "string", "preamble"];

// ---------------------------------------------------------------------
// Utilitaires
// ---------------------------------------------------------------------

/** Échappe une valeur pour l'afficher en HTML. */
function h(?string $s): string
{
    return htmlspecialchars($s ?? "", ENT_QUOTES, "UTF-8");
}

/** Tronque un texte à $max caractères (sans mbstring). */
function shorten(string $s, int $max): string
{
    if (preg_match('/^.{0,' . $max . '}/su', $s, $m) !== 1) return $s;
    return $m[0] === $s ? $s : rtrim($m[0]) . "…";
}

/** Forme normalisée d'un DOI pour comparer (sans préfixe https://doi.org/, en minuscules). */
function normalizeDoi(string $doi): string
{
    return strtolower(trim(preg_replace('#^https?://(dx\.)?doi\.org/#i', "", trim($doi))));
}

// ---------------------------------------------------------------------
// Lecture du .bib
// ---------------------------------------------------------------------

/**
 * Lit une valeur délimitée par des accolades, en gérant l'imbrication.
 * @param string $s Le texte complet.
 * @param int $pos Position de l'accolade ouvrante (modifiée : position après l'accolade fermante).
 * @return string|null Le contenu entre les accolades, null si l'accolade n'est jamais refermée.
 */
function readBraced(string $s, int &$pos): ?string
{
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

/** Nettoie une valeur : retire les accolades de mise en forme et les retours à la ligne. */
function cleanBibValue(string $v): string
{
    $v = preg_replace('/\s+/u', ' ', $v);
    $v = str_replace(["{", "}"], "", $v);
    return trim($v);
}

/**
 * Analyse le contenu d'un fichier .bib.
 * @param string $content Le contenu du fichier (UTF-8).
 * @return array ["entries" => liste de ["type","cle","ligne","fields"], "warnings" => anomalies globales (texte)].
 */
function parseBib(string $content): array
{
    $entries = [];
    $warnings = [];
    $pos = 0;
    $len = strlen($content);
    $lineAt = 0;     // position jusqu'à laquelle les lignes ont été comptées
    $line = 1;

    while ($pos < $len && preg_match('/@\s*([A-Za-z]+)\s*\{/', $content, $m, PREG_OFFSET_CAPTURE, $pos)) {
        $type = strtolower($m[1][0]);
        $start = $m[0][1];
        $line += substr_count($content, "\n", $lineAt, $start - $lineAt);
        $lineAt = $start;

        $bracePos = $start + strlen($m[0][0]) - 1;        // position du "{"
        $end = $bracePos;
        $body = readBraced($content, $end);
        if ($body === null) {
            $warnings[] = "Ligne $line : l'entrée @$type n'est pas terminée (accolade fermante manquante). "
                . "Cette entrée et la suite du fichier n'ont pas pu être lues.";
            break;
        }
        $pos = $end;

        if (in_array($type, BIB_IGNORED_TYPES, true)) continue;

        // Clé = tout ce qui précède la première virgule
        $comma = strpos($body, ",");
        if ($comma === false) {
            $warnings[] = "Ligne $line : l'entrée @$type n'a ni clé ni champs, elle est ignorée.";
            continue;
        }
        $cle = trim(substr($body, 0, $comma));
        $rest = substr($body, $comma + 1);

        // Champs : nom = {valeur} | "valeur" | nombre
        $fields = [];
        $i = 0;
        $n = strlen($rest);
        $broken = false;
        while ($i < $n) {
            if (!preg_match('/\G[\s,]*([A-Za-z][A-Za-z0-9_\-]*)\s*=\s*/', $rest, $fm, 0, $i)) break;
            $name = strtolower($fm[1]);
            $i += strlen($fm[0]);
            if ($i >= $n) { $broken = true; break; }

            if ($rest[$i] === "{") {
                $value = readBraced($rest, $i);
                if ($value === null) { $broken = true; break; }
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
        // Du texte restant qui n'a pas pu être lu comme "champ = valeur"
        if ($broken || trim(substr($rest, min($i, $n)), " \t\r\n,") !== "") {
            $warnings[] = "Ligne $line : une partie de l'entrée « $cle » n'a pas pu être lue (syntaxe BibTeX incorrecte), "
                . "les champs suivants sont absents.";
        }

        $entries[] = ["type" => $type, "cle" => $cle, "ligne" => $line, "fields" => $fields];
    }
    return ["entries" => $entries, "warnings" => $warnings];
}

// ---------------------------------------------------------------------
// Rapport d'anomalies
// ---------------------------------------------------------------------

/**
 * Analyse les entrées et ajoute à chacune : "status" (ok | warning | error) et "issues" (liste de [niveau, message]).
 *  - error   : l'entrée ne peut pas être importée (titre/clé manquants, doublon...).
 *  - warning : importable, mais une information est manquante ou suspecte.
 *  - info    : simple remarque (champs non conservés, résumé absent...).
 * La comparaison avec la base est refaite à chaque appel : le rapport reflète toujours l'état actuel de la table.
 */
function analyzeEntries(PDO $bdd, array $entries): array
{
    // Contenu actuel de la table, chargé une seule fois
    $dbDois = [];
    $dbNoDoi = [];
    $dbKeys = [];
    foreach (getImportedPublications($bdd) as $r) {
        if ($r["doi"] !== null && $r["doi"] !== "") $dbDois[normalizeDoi($r["doi"])] = true;
        else $dbNoDoi[$r["cle"] . "\0" . $r["title"]] = true;
        $dbKeys[$r["cle"]] = true;
    }

    $seenDoi = [];     // doi normalisé => ligne de la 1re occurrence dans le fichier
    $seenNoDoi = [];
    $seenKey = [];
    $currentYear = (int)date("Y");

    foreach ($entries as $idx => $e) {
        $f = $e["fields"];
        $issues = [];
        $add = function (string $level, string $msg) use (&$issues) { $issues[] = [$level, $msg]; };

        // --- Erreurs : l'entrée est exclue ---
        if ($e["cle"] === "") $add("error", "Clé de l'entrée manquante.");
        if (($f["title"] ?? "") === "") $add("error", "Titre manquant (champ obligatoire).");

        $doi = ($f["doi"] ?? "");
        $title = ($f["title"] ?? "");
        if ($doi !== "") {
            $nd = normalizeDoi($doi);
            if (isset($dbDois[$nd])) {
                $add("error", "Doublon : ce DOI existe déjà en base.");
            }
            if (isset($seenDoi[$nd])) {
                $add("error", "Doublon : ce DOI apparaît déjà dans le fichier (ligne " . $seenDoi[$nd] . ").");
            } else {
                $seenDoi[$nd] = $e["ligne"];
            }
        } else {
            $k = $e["cle"] . "\0" . $title;
            if (isset($dbNoDoi[$k])) $add("error", "Doublon : une publication sans DOI avec la même clé et le même titre existe déjà en base.");
            if (isset($seenNoDoi[$k])) $add("error", "Doublon : même clé et même titre déjà présents dans le fichier (ligne " . $seenNoDoi[$k] . ").");
            else $seenNoDoi[$k] = $e["ligne"];
        }

        // --- Avertissements : importable mais à vérifier ---
        if ($e["cle"] !== "") {
            if (isset($seenKey[$e["cle"]])) $add("warning", "Clé « " . $e["cle"] . " » déjà utilisée dans le fichier (ligne " . $seenKey[$e["cle"]] . ").");
            else $seenKey[$e["cle"]] = $e["ligne"];
            if (isset($dbKeys[$e["cle"]])) $add("warning", "Une publication avec la même clé existe déjà en base.");
        }
        if ($doi === "") {
            $add("warning", "DOI absent : la détection des doublons est moins fiable.");
        } elseif (!preg_match('#10\.\d{4,9}/\S+#', $doi)) {
            $add("warning", "Le DOI « $doi » n'a pas un format valide.");
        }
        if (($f["year"] ?? "") === "") {
            $add("warning", "Année manquante.");
        } elseif (!preg_match('/^\d{4}$/', $f["year"])) {
            $add("warning", "Année « " . $f["year"] . " » non numérique : la valeur ne sera pas enregistrée.");
        } elseif ((int)$f["year"] < 1900 || (int)$f["year"] > $currentYear + 2) {
            $add("warning", "Année « " . $f["year"] . " » peu vraisemblable.");
        }
        if (($f["author"] ?? "") === "") $add("warning", "Auteurs manquants.");
        if ($e["type"] === "article" && ($f["journal"] ?? "") === "") $add("warning", "Revue (journal) manquante pour un article.");
        if (($f["issn"] ?? "") !== "" && !preg_match('/^\d{4}-?\d{3}[\dXx]$/', $f["issn"])) {
            $add("warning", "ISSN « " . $f["issn"] . " » invalide (format attendu : 1234-567X).");
        }
        if (($f["url"] ?? "") !== "" && !filter_var($f["url"], FILTER_VALIDATE_URL)) {
            $add("warning", "URL « " . shorten($f["url"], 60) . " » invalide.");
        }

        // --- Informations ---
        if (($f["abstract"] ?? "") === "") $add("info", "Résumé (abstract) absent.");
        if (($f["keywords"] ?? "") === "") $add("info", "Mots-clés absents.");
        $ignored = array_diff(array_keys($f), BIB_FIELDS);
        if ($ignored) $add("info", "Champs non conservés (pas de colonne correspondante) : " . implode(", ", $ignored) . ".");

        $levels = array_column($issues, 0);
        $entries[$idx]["issues"] = $issues;
        $entries[$idx]["status"] = in_array("error", $levels, true) ? "error"
            : (in_array("warning", $levels, true) ? "warning" : "ok");
    }
    return $entries;
}

/** Compte les entrées par statut : ["ok"=>, "warning"=>, "error"=>]. */
function countStatus(array $entries): array
{
    $c = ["ok" => 0, "warning" => 0, "error" => 0];
    foreach ($entries as $e) $c[$e["status"]]++;
    return $c;
}

// ---------------------------------------------------------------------
// Requêtes SQL (table ImportPublication)
// ---------------------------------------------------------------------

/**
 * Donne la clé, le titre et le DOI de toutes les publications déjà importées.
 * Sert à détecter les doublons avant l'import.
 * @param PDO $bdd The connection to the database.
 * @return array Les lignes de la table, avec les colonnes cle, title et doi.
 */
function getImportedPublications(PDO $bdd): array
{
    return $bdd->query("SELECT cle, title, doi FROM ImportPublication")->fetchAll();
}

/**
 * Insère les entrées données (déjà filtrées) dans ImportPublication, en une seule transaction.
 * @param PDO $bdd The connection to the database.
 * @param array $entries Les entrées analysées ("type", "cle", "fields").
 * @return array ["inserted" => int, "skipped" => int (refusées par la base), "error" => string|null]
 */
function insertEntries(PDO $bdd, array $entries): array
{
    $result = ["inserted" => 0, "skipped" => 0, "error" => null];
    if (!$entries) return $result;

    $insert = $bdd->prepare(
        "INSERT INTO ImportPublication (typeEntree, cle, title, journal, volume, pages, year, issn, doi, url, author, keywords, abstract)
         VALUES (:type, :cle, :title, :journal, :volume, :pages, :year, :issn, :doi, :url, :author, :keywords, :abstract)
         ON CONFLICT (doi) DO NOTHING"
    );

    $bdd->beginTransaction();
    try {
        foreach ($entries as $e) {
            $f = $e["fields"];
            $year = (isset($f["year"]) && preg_match('/^\d{4}$/', $f["year"])) ? (int)$f["year"] : null;
            $insert->execute([
                "type"     => $e["type"],
                "cle"      => $e["cle"],
                "title"    => $f["title"],
                "journal"  => ($f["journal"] ?? "") ?: null,
                "volume"   => ($f["volume"] ?? "") ?: null,
                "pages"    => ($f["pages"] ?? "") ?: null,
                "year"     => $year,
                "issn"     => ($f["issn"] ?? "") ?: null,
                "doi"      => ($f["doi"] ?? "") ?: null,
                "url"      => ($f["url"] ?? "") ?: null,
                "author"   => ($f["author"] ?? "") ?: null,
                "keywords" => ($f["keywords"] ?? "") ?: null,
                "abstract" => ($f["abstract"] ?? "") ?: null,
            ]);
            if ($insert->rowCount() > 0) $result["inserted"]++;
            else $result["skipped"]++;
        }
        $bdd->commit();
    } catch (PDOException $e) {
        $bdd->rollBack();
        $result["inserted"] = 0;
        $result["error"] = "Erreur base de données : aucune entrée n'a été importée.";
    }
    return $result;
}