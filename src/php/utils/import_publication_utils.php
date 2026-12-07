<?php
/**
 * Fichier technique : lecture d'un fichier .bib (BibTeX) et import dans la table ImportPublication.
 * Utilisé par activity/import_publication.php.
 */
require_once __DIR__ . "/bdd_connect.php";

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

/**
 * Nettoie une valeur : retire les accolades de mise en forme et les retours à la ligne.
 */
function cleanBibValue(string $v): string
{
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
{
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
{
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
