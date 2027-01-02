<?php
/**
 * Méthodes utilisées par les pages d'import de publications (activity/import_publication.php)
 * et d'annulation d'un import (activity/cancel_import.php) :
 * lecture d'un fichier .bib (BibTeX), rapport d'anomalies et requêtes SQL
 * (tables ImportPublication, PublicationUtilisateur et LotImport).
 */
require_once __DIR__ . "/bdd_connect.php";
require_once __DIR__ . "/general_utils.php";
require_once __DIR__ . "/campaign_utils.php";

const MAX_BIB_SIZE = 5 * 1024 * 1024;   // 5 Mo
const MAX_ENTRIES  = 2000;              // Limite de la prévisualisation

// Colonnes de ImportPublication alimentées par les lignes du .bib
const BIB_FIELDS = ["title", "journal", "volume", "pages", "year", "issn", "doi", "url", "author", "keywords", "abstract"];

// Types BibTeX qui ne sont pas des publications
const BIB_IGNORED_TYPES = ["comment", "string", "preamble"];

// =====================================================================
// UTILITAIRES
// =====================================================================

/**
 * Shorten a text to a maximum number of characters.
 * @param string $text The text.
 * @param int $max The maximum number of characters.
 * @return string The text, followed by "…" if it was shortened.
 */
function shorten(string $text, int $max):string
{
    if (preg_match('/^.{0,' . $max . '}/su', $text, $match) !== 1 || $match[0] === $text) {
        return $text;
    }
    return rtrim($match[0]) . "…";
}

/**
 * Get the normalized form of a DOI, used to compare them (without https://doi.org/, in lowercase).
 * @param string $doi The DOI.
 * @return string The normalized DOI.
 */
function normalizeDoi(string $doi):string
{
    return strtolower(trim(preg_replace('#^https?://(dx\.)?doi\.org/#i', "", trim($doi))));
}

/**
 * Convert the content of a file to UTF-8 and remove its BOM.
 * @param string $content The content of the file (UTF-8 or ISO-8859-1).
 * @return string The content in UTF-8.
 */
function convertToUtf8(string $content):string
{
    $content = preg_replace('/^\xEF\xBB\xBF/', "", $content);
    if (preg_match('//u', $content) === 1) {
        return $content;
    }
    return mb_convert_encoding($content, "UTF-8", "ISO-8859-1");
}

// =====================================================================
// LECTURE DU .BIB
// =====================================================================

/**
 * Read a value between braces, which can contain other braces.
 * @param string $text The whole text.
 * @param int $pos The position of the opening brace (modified : position after the closing brace).
 * @return string|null The content between the braces, null if the brace is never closed.
 */
function readBraced(string $text, int &$pos):?string
{
    $length = strlen($text);
    $start  = $pos + 1;
    $depth  = 0;

    for ($i = $pos; $i < $length; $i++) {
        if ($text[$i] === "\\") {
            $i++;       // \{ et \} ne comptent pas
        } elseif ($text[$i] === "{") {
            $depth++;
        } elseif ($text[$i] === "}") {
            $depth--;
            if ($depth === 0) {
                $pos = $i + 1;
                return substr($text, $start, $i - $start);
            }
        }
    }
    return null;
}

/**
 * Read a value between quotation marks.
 * @param string $text The whole text.
 * @param int $pos The position of the opening quotation mark (modified : position after the closing one).
 * @return string The content between the quotation marks.
 */
function readQuoted(string $text, int &$pos):string
{
    $length = strlen($text);
    $start  = $pos + 1;
    $depth  = 0;
    $i      = $start;

    // Un guillemet placé entre accolades ne termine pas la valeur
    while ($i < $length && !($text[$i] === '"' && $depth === 0)) {
        if ($text[$i] === "\\") {
            $i++;
        } elseif ($text[$i] === "{") {
            $depth++;
        } elseif ($text[$i] === "}") {
            $depth--;
        }
        $i++;
    }
    $pos = $i + 1;
    return substr($text, $start, $i - $start);
}

/**
 * Clean a value : remove the braces used for the layout and the line breaks.
 * @param string $value The value.
 * @return string The cleaned value.
 */
function cleanBibValue(string $value):string
{
    $value = preg_replace('/\s+/u', ' ', $value);
    return trim(str_replace(["{", "}"], "", $value));
}

/**
 * Read the fields of an entry : name = {value} | "value" | number.
 * @param string $text The text following the key of the entry.
 * @return array ['fields' => name => value, 'complete' => false if a part of the text couldn't be read].
 */
function parseBibFields(string $text):array
{
    $fields = [];
    $length = strlen($text);
    $pos    = 0;

    while ($pos < $length && preg_match('/\G[\s,]*([A-Za-z][A-Za-z0-9_\-]*)\s*=\s*/', $text, $match, 0, $pos)) {
        $pos = $pos + strlen($match[0]);
        if ($pos >= $length) {
            return ["fields" => $fields, "complete" => false];
        }

        if ($text[$pos] === "{") {
            $value = readBraced($text, $pos);
            if ($value === null) {
                return ["fields" => $fields, "complete" => false];
            }
        } elseif ($text[$pos] === '"') {
            $value = readQuoted($text, $pos);
        } else {
            $end   = $pos + strcspn($text, ",", $pos);
            $value = substr($text, $pos, $end - $pos);
            $pos   = $end;
        }
        $fields[strtolower($match[1])] = cleanBibValue($value);
    }

    // S'il reste du texte, il n'a pas pu être lu comme "champ = valeur"
    $remaining = trim(substr($text, min($pos, $length)), " \t\r\n,");
    return ["fields" => $fields, "complete" => $remaining === ""];
}

/**
 * Read the content of a .bib file.
 * @param string $content The content of the file (UTF-8).
 * @return array ['entries' => list of ('type', 'cle', 'ligne', 'fields'), 'warnings' => anomalies of the file (text)].
 */
function parseBib(string $content):array
{
    $entries  = [];
    $warnings = [];
    $pos      = 0;

    while (preg_match('/@\s*([A-Za-z]+)\s*\{/', $content, $match, PREG_OFFSET_CAPTURE, $pos)) {
        $type  = strtolower($match[1][0]);
        $start = $match[0][1];
        $line  = substr_count($content, "\n", 0, $start) + 1;

        // Lecture de toute l'entrée, depuis son accolade ouvrante
        $pos  = $start + strlen($match[0][0]) - 1;
        $body = readBraced($content, $pos);
        if ($body === null) {
            $warnings[] = "Ligne $line : l'entrée @$type n'est pas terminée (accolade fermante manquante). "
                . "Cette entrée et la suite du fichier n'ont pas pu être lues.";
            break;
        }
        if (in_array($type, BIB_IGNORED_TYPES)) {
            continue;
        }

        // La clé est tout ce qui précède la première virgule
        $comma = strpos($body, ",");
        if ($comma === false) {
            $warnings[] = "Ligne $line : l'entrée @$type n'a ni clé ni champs, elle est ignorée.";
            continue;
        }
        $key    = trim(substr($body, 0, $comma));
        $result = parseBibFields(substr($body, $comma + 1));
        if (!$result["complete"]) {
            $warnings[] = "Ligne $line : une partie de l'entrée « $key » n'a pas pu être lue (syntaxe BibTeX incorrecte), "
                . "les champs suivants sont absents.";
        }

        $entries[] = ["type" => $type, "cle" => $key, "ligne" => $line, "fields" => $result["fields"]];
    }
    return ["entries" => $entries, "warnings" => $warnings];
}

// =====================================================================
// CO-AUTEURS
// =====================================================================

/**
 * Get the normalized form of a name, used to compare them : lowercase letters only, without accents.
 * Ex : "Jean-Hélène" -> "jeanhelene".
 * @param string $name The name.
 * @return string The normalized name.
 */
function normalizeName(string $name):string
{
    static $transliterator = null;
    $transliterator ??= Transliterator::create('Any-Latin; Latin-ASCII; Lower(); [^a-z] Remove');

    // Accents écrits en LaTeX : \'e, \^o, \c c...
    $name = preg_replace('/\\\\([\'`^"~=.]|[cvuHkr]\s*(?=[a-zA-Z]))/', "", $name);
    return $transliterator->transliterate($name);
}

/**
 * Get all the Users grouped by normalized last name, used to find the co-authors.
 * @param PDO $bdd The connection to the database.
 * @return array The Users ('utilisateur', 'nom', 'prenom') by normalized last name.
 */
function getUsersByLastName(PDO $bdd):array
{
    $rtn = [];
    foreach (getUser($bdd) as $user) {
        $rtn[normalizeName($user["nom"])][] = $user;
    }
    return $rtn;
}

/**
 * Compare the first name written in a .bib file with the one of a User.
 * @param string $written The first name in the file. Ex : "Marie", "Marie J.", "M.".
 * @param string $firstname The User's first name.
 * @return string|null 'complet' if they are the same, 'initiale' if only the initial matches, null if they are different.
 */
function compareFirstName(string $written, string $firstname):?string
{
    $firstname = normalizeName($firstname);
    $firstWord = preg_split('/\s+/u', trim($written))[0];
    if ($firstname === "" || normalizeName($written) === "") {
        return null;
    }
    if (normalizeName($written) === $firstname || normalizeName($firstWord) === $firstname) {
        return "complet";
    }

    // Prénom abrégé : "M.", "M", "M.-C.", "M. J."
    if (preg_match('/^(\p{L}(\.|\b)[\s\-]*)+$/u', trim($written)) && normalizeName($written)[0] === $firstname[0]) {
        return "initiale";
    }
    return null;
}

/**
 * Find the Users matching an author of a .bib file, written "Nom, Prénom" or "Prénom Nom".
 * @param array $users The Users given by getUsersByLastName.
 * @param string $author The author.
 * @return array The matching Users with 'precision' ('complet' or 'initiale').
 *               If some match with their whole first name, only those are returned.
 */
function findAuthor(array $users, string $author):array
{
    // Toutes les façons de séparer le prénom du nom
    $names = [];
    $parts = array_map("trim", explode(",", $author));
    if (count($parts) > 1) {
        $names[] = [end($parts), $parts[0]];
    } else {
        $words = preg_split('/\s+/u', trim($author));
        for ($i = 1; $i < count($words); $i++) {
            $names[] = [implode(" ", array_slice($words, 0, $i)), implode(" ", array_slice($words, $i))];
        }
    }

    $found = ["complet" => [], "initiale" => []];
    foreach ($names as [$firstname, $lastname]) {
        foreach ($users[normalizeName($lastname)] ?? [] as $user) {
            $precision = compareFirstName($firstname, $user["prenom"]);
            if ($precision !== null) {
                $user["precision"] = $precision;
                $found[$precision][$user["utilisateur"]] = $user;
            }
        }
    }
    return array_values($found["complet"] ?: $found["initiale"]);
}

/**
 * Find the Users who are among the authors of a publication.
 * @param array $users The Users given by getUsersByLastName.
 * @param string $authors The authors, separated by " and ".
 * @return array ['coauteurs' => the Users with their 'precision', by User's ID,
 *                'homonymes' => the authors matching several Users (nobody is chosen)].
 */
function findCoAuthors(array $users, string $authors):array
{
    $coAuthors = [];
    $homonyms  = [];
    foreach (preg_split('/\s+and\s+/i', $authors) as $author) {
        $matches = findAuthor($users, $author);
        if (count($matches) === 1) {
            $coAuthors[$matches[0]["utilisateur"]] = $matches[0];
        } elseif (count($matches) > 1) {
            $homonyms[] = trim($author);
        }
    }
    return ["coauteurs" => $coAuthors, "homonymes" => $homonyms];
}

// =====================================================================
// RAPPORT D'ANOMALIES
// =====================================================================

/**
 * Analyze the entries of a file, compared to the current content of the database.
 * Each entry receives :
 *  - 'issues' : list of [level, message], where the level is
 *      'error' (the entry can't be imported), 'warning' (to be checked) or 'info' (simple remark),
 *  - 'status' : 'error', 'warning' or 'ok' (the worst level found),
 *  - 'idexistant' : the id of the publication if it is already in the database (imported by a co-author), else null,
 *  - 'coauteurs' : the other Users found among the authors and not associated with the publication yet, by User's ID.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param array $entries The entries given by parseBib.
 * @return array The entries with 'issues', 'status', 'idexistant' and 'coauteurs'.
 */
function analyzeEntries(PDO $bdd, string $user, array $entries):array
{
    // Publications déjà en base, retrouvées par leur DOI ou, à défaut, par leur clé et leur titre
    $knownPublications = [];
    $knownKeys         = [];
    foreach (getImportedPublications($bdd, $user) as $publication) {
        $id = getPublicationIdentity($publication["doi"] ?? "", $publication["cle"], $publication["title"]);
        $knownPublications[$id] = $publication;
        $knownKeys[$publication["cle"]] = true;
    }

    $users            = getUsersByLastName($bdd);
    $seenPublications = [];     // Publications déjà vues dans le fichier => leur ligne
    $seenKeys         = [];     // Clés déjà vues dans le fichier => leur ligne

    foreach ($entries as $index => $entry) {
        $key    = $entry["cle"];
        $title  = $entry["fields"]["title"] ?? "";
        $doi    = $entry["fields"]["doi"]   ?? "";
        $id     = getPublicationIdentity($doi, $key, $title);
        $known  = $knownPublications[$id] ?? null;
        $issues = [];

        // Erreurs : l'entrée est exclue
        if ($key === "") {
            $issues[] = ["error", "Clé de l'entrée manquante."];
        }
        if ($title === "") {
            $issues[] = ["error", "Titre manquant (champ obligatoire)."];
        }
        if (isYearFrozen($bdd, $entry["fields"]["year"] ?? "")) {
            $issues[] = ["error", "Les données de l'année " . $entry["fields"]["year"] . " sont gelées : import impossible."];
        }
        if ($known && $known["importee"]) {
            $issues[] = ["error", "Doublon : vous avez déjà importé cette publication."];
        }
        if (isset($seenPublications[$id])) {
            $issues[] = ["error", "Doublon : cette publication apparaît déjà dans le fichier (ligne " . $seenPublications[$id] . ")."];
        } else {
            $seenPublications[$id] = $entry["ligne"];
        }

        // Avertissements : l'entrée est importable mais à vérifier
        if ($known && !$known["importee"] && $known["rattache"]) {
            $issues[] = ["warning", "Un co-auteur vous a déjà rattaché à cette publication : l'import le confirmera, sans créer de doublon."];
        } elseif ($known && !$known["importee"]) {
            $issues[] = ["warning", "Publication déjà en base : vous y serez rattaché comme co-auteur, sans créer de doublon."];
        } elseif (!$known && isset($knownKeys[$key])) {
            $issues[] = ["warning", "Une autre publication avec la même clé existe déjà en base."];
        }
        if ($key !== "" && isset($seenKeys[$key])) {
            $issues[] = ["warning", "Clé « $key » déjà utilisée dans le fichier (ligne " . $seenKeys[$key] . ")."];
        } else {
            $seenKeys[$key] = $entry["ligne"];
        }

        // Co-auteurs : l'utilisateur et les personnes déjà rattachées ne sont pas proposés
        $result    = findCoAuthors($users, $entry["fields"]["author"] ?? "");
        $coAuthors = $result["coauteurs"];
        unset($coAuthors[$user]);
        if ($known) {
            $coAuthors = array_diff_key($coAuthors, array_flip(getPublicationAuthors($bdd, $known["idimport"])));
        }
        foreach ($coAuthors as $coAuthor) {
            if ($coAuthor["precision"] === "initiale") {
                $issues[] = ["warning", "Prénom abrégé : cochez " . $coAuthor["prenom"] . " " . $coAuthor["nom"] . " s'il s'agit bien de cette personne."];
            }
        }
        foreach ($result["homonymes"] as $homonym) {
            $issues[] = ["warning", "Plusieurs personnels correspondent à « $homonym » : aucun n'est rattaché."];
        }

        $issues = array_merge($issues, checkBibFields($entry["type"], $entry["fields"]));

        // Le statut de l'entrée est celui de son anomalie la plus grave
        $levels = array_column($issues, 0);
        $status = "ok";
        if (in_array("error", $levels)) {
            $status = "error";
        } elseif (in_array("warning", $levels)) {
            $status = "warning";
        }

        $entries[$index]["issues"]     = $issues;
        $entries[$index]["status"]     = $status;
        $entries[$index]["idexistant"] = $known ? (int)$known["idimport"] : null;
        $entries[$index]["coauteurs"]  = $coAuthors;
    }
    return $entries;
}

/**
 * Get the text identifying a publication : its DOI or, if it has none, its key and title.
 * @param string $doi The publication's DOI (can be empty).
 * @param string $key The publication's BibTeX key.
 * @param string $title The publication's title.
 * @return string The identity, equal for two entries describing the same publication.
 */
function getPublicationIdentity(string $doi, string $key, string $title):string
{
    return $doi !== "" ? "doi:" . normalizeDoi($doi) : "cle:" . $key . "\0" . $title;
}

/**
 * Check the fields of an entry : missing or suspicious values.
 * @param string $type The BibTeX type of the entry.
 * @param array $fields The fields of the entry (name => value).
 * @return array The anomalies : list of [level, message], 'warning' or 'info' only.
 */
function checkBibFields(string $type, array $fields):array
{
    $issues = [];
    $doi    = $fields["doi"]  ?? "";
    $year   = $fields["year"] ?? "";
    $issn   = $fields["issn"] ?? "";
    $url    = $fields["url"]  ?? "";

    if ($doi === "") {
        $issues[] = ["warning", "DOI absent : la détection des doublons est moins fiable."];
    } elseif (!preg_match('#10\.\d{4,9}/\S+#', $doi)) {
        $issues[] = ["warning", "Le DOI « $doi » n'a pas un format valide."];
    }

    if ($year === "") {
        $issues[] = ["warning", "Année manquante."];
    } elseif (!preg_match('/^\d{4}$/', $year)) {
        $issues[] = ["warning", "Année « $year » non numérique : la valeur ne sera pas enregistrée."];
    } elseif ((int)$year < 1900 || (int)$year > (int)date("Y") + 2) {
        $issues[] = ["warning", "Année « $year » peu vraisemblable."];
    }

    if (($fields["author"] ?? "") === "") {
        $issues[] = ["warning", "Auteurs manquants."];
    }
    if ($type === "article" && ($fields["journal"] ?? "") === "") {
        $issues[] = ["warning", "Revue (journal) manquante pour un article."];
    }
    if ($issn !== "" && !preg_match('/^\d{4}-?\d{3}[\dXx]$/', $issn)) {
        $issues[] = ["warning", "ISSN « $issn » invalide (format attendu : 1234-567X)."];
    }
    if ($url !== "" && !filter_var($url, FILTER_VALIDATE_URL)) {
        $issues[] = ["warning", "URL « " . shorten($url, 60) . " » invalide."];
    }

    if (($fields["abstract"] ?? "") === "") {
        $issues[] = ["info", "Résumé (abstract) absent."];
    }
    if (($fields["keywords"] ?? "") === "") {
        $issues[] = ["info", "Mots-clés absents."];
    }
    $ignored = array_diff(array_keys($fields), BIB_FIELDS);
    if (count($ignored) > 0) {
        $issues[] = ["info", "Champs non conservés (pas de colonne correspondante) : " . implode(", ", $ignored) . "."];
    }
    return $issues;
}

/**
 * Count the entries by status.
 * @param array $entries The entries given by analyzeEntries.
 * @return array The number of entries ('ok', 'warning', 'error').
 */
function countStatus(array $entries):array
{
    $count = ["ok" => 0, "warning" => 0, "error" => 0];
    foreach ($entries as $entry) {
        $count[$entry["status"]]++;
    }
    return $count;
}

// =====================================================================
// PUBLICATIONS
// =====================================================================

/**
 * Get all the publications already imported, used to find the duplicates.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @return array The publications ('idimport', 'cle', 'title', 'doi',
 *               'rattache' : true if the User is one of its authors, 'importee' : true if they imported it themselves).
 */
function getImportedPublications(PDO $bdd, string $user):array
{
    return prepareAndExecute($bdd,
        "SELECT p.idimport, p.cle, p.title, p.doi,
                COUNT(pu.idlot) > 0 AS rattache,
                COUNT(l.idlot) > 0 AS importee
         FROM importpublication p
         LEFT JOIN publicationutilisateur pu ON pu.idimport = p.idimport AND pu.utilisateur = ?
         LEFT JOIN lotimport l ON l.idlot = pu.idlot AND l.utilisateur = pu.utilisateur
         GROUP BY p.idimport",
        [$user])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Add a new publication. If its DOI is already in the database, nothing is added.
 * @param PDO $bdd The connection to the database.
 * @param int $idLot The import creating the publication.
 * @param array $entry The entry ('type', 'cle', 'fields').
 * @return int|null The id of the new publication, null if its DOI already exists.
 */
function addPublication(PDO $bdd, int $idLot, array $entry):?int
{
    $values = [$idLot, $entry["type"], $entry["cle"]];
    foreach (BIB_FIELDS as $field) {
        $value = $entry["fields"][$field] ?? "";
        if ($field === "year" && !preg_match('/^\d{4}$/', $value)) {
            $value = "";
        }
        $values[] = $value !== "" ? $value : null;
    }

    $id = prepareAndExecute($bdd,
        "INSERT INTO importpublication (idlot, typeentree, cle, " . implode(", ", BIB_FIELDS) . ")
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON CONFLICT (doi) DO NOTHING RETURNING idimport", $values)->fetchColumn();
    return $id === false ? null : $id;
}

/**
 * Get the Users associated with a publication.
 * @param PDO $bdd The connection to the database.
 * @param int $idPublication The publication's ID.
 * @return array The Users' IDs (list of strings).
 */
function getPublicationAuthors(PDO $bdd, int $idPublication):array
{
    return prepareAndExecute($bdd, "SELECT DISTINCT utilisateur FROM publicationutilisateur WHERE idimport = ?",
        [$idPublication])->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Check if a User imported a publication themselves (and didn't cancel this import).
 * @param PDO $bdd The connection to the database.
 * @param int $idPublication The publication's ID.
 * @param string $user The User's ID.
 * @return bool
 */
function hasImportedPublication(PDO $bdd, int $idPublication, string $user):bool
{
    return prepareAndExecute($bdd,
        "SELECT 1 FROM publicationutilisateur pu
         JOIN lotimport l ON l.idlot = pu.idlot AND l.utilisateur = pu.utilisateur
         WHERE pu.idimport = ? AND pu.utilisateur = ?", [$idPublication, $user])->fetchColumn() !== false;
}

/**
 * Associate a User with a publication, as one of its authors.
 * @param PDO $bdd The connection to the database.
 * @param int $idPublication The publication's ID.
 * @param string $user The User's ID.
 * @param int $idLot The import creating this association.
 * @param bool $confirmed False for a co-author, who stays pending until they accept.
 * @return void
 */
function addPublicationAuthor(PDO $bdd, int $idPublication, string $user, int $idLot, bool $confirmed = true):void
{
    prepareAndExecute($bdd, "INSERT INTO publicationutilisateur (idimport, utilisateur, idlot, confirme) VALUES (?, ?, ?, ?)",
        [$idPublication, $user, $idLot, $confirmed ? "true" : "false"]);
}

// =====================================================================
// IMPORTS (LOTS)
// =====================================================================

/**
 * Validate an import : add the new publications and associate the User with all of them (all or nothing).
 * A publication already imported by a co-author isn't added again, the User is only associated with it.
 * The co-authors of each entry are invited (pending until they accept), except those already associated.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param string $filename The name of the imported file.
 * @param array $entries The entries to import, given by analyzeEntries ('coauteurs' : only those to associate).
 * @return array The number of publications 'ajoutees' (new) and 'rattachees' (already in the database),
 *               and the 'invitations' : titles of the publications by invited co-author's ID.
 * @throws PDOException If the import failed, nothing is saved.
 */
function addImport(PDO $bdd, string $user, string $filename, array $entries):array
{
    $added       = 0;
    $linked      = 0;
    $invitations = [];

    $bdd->beginTransaction();
    try {
        $idLot = (int) prepareAndExecute($bdd,
            "INSERT INTO lotimport (utilisateur, fichier, nbpublications) VALUES (?, ?, ?) RETURNING idlot",
            [$user, $filename, count($entries)])->fetchColumn();

        foreach ($entries as $entry) {
            $idPublication = $entry["idexistant"];
            $isNew         = false;
            if ($idPublication === null) {
                $idPublication = addPublication($bdd, $idLot, $entry);
                $isNew         = $idPublication !== null;
            }
            if ($idPublication === null) {
                // Un co-auteur a importé la même publication entre l'analyse et l'ajout
                $idPublication = (int) prepareAndExecute($bdd, "SELECT idimport FROM importpublication WHERE doi = ?",
                    [$entry["fields"]["doi"]])->fetchColumn();
            }

            // Publication déjà importée par l'utilisateur (par exemple depuis un autre onglet)
            if (hasImportedPublication($bdd, $idPublication, $user)) {
                continue;
            }
            addPublicationAuthor($bdd, $idPublication, $user, $idLot);
            if ($isNew) {
                $added++;
            } else {
                $linked++;
            }

            $alreadyLinked = getPublicationAuthors($bdd, $idPublication);
            foreach (array_keys($entry["coauteurs"]) as $coAuthor) {
                if (!in_array($coAuthor, $alreadyLinked)) {
                    addPublicationAuthor($bdd, $idPublication, $coAuthor, $idLot, false);
                    $invitations[$coAuthor][] = $entry["fields"]["title"];
                }
            }
        }

        if ($added + $linked === 0) {
            $bdd->rollBack();       // Rien de nouveau : on ne garde pas un import vide
        } else {
            prepareAndExecute($bdd, "UPDATE lotimport SET nbpublications = ? WHERE idlot = ?", [$added + $linked, $idLot]);
            $bdd->commit();
        }
    }
    catch (PDOException $e) {
        $bdd->rollBack();
        throw $e;
    }
    return ["ajoutees" => $added, "rattachees" => $linked, "invitations" => $invitations];
}

/**
 * Get all the validated imports of a User (including the canceled ones), from the newest to the oldest.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @return array The imports ('idlot', 'fichier', 'nbpublications', 'date_import', 'date_annulation' : null if not canceled).
 */
function getUserImports(PDO $bdd, string $user):array
{
    return prepareAndExecute($bdd,
        "SELECT idlot, fichier, nbpublications,
                to_char(date_import, 'DD/MM/YYYY HH24:MI') AS date_import,
                to_char(date_annulation, 'DD/MM/YYYY HH24:MI') AS date_annulation
         FROM lotimport
         WHERE utilisateur = ?
         ORDER BY idlot DESC",
        [$user])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Cancel a validated import (all or nothing) : all the associations it created are removed (User and co-authors).
 * A publication is deleted only if it comes from an import and nobody is associated with it anymore.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID, who can only cancel their own imports.
 * @param int $idLot The import's ID.
 * @return array|null The number of publications 'supprimees' and 'conservees',
 *                    null if the import doesn't exist, belongs to someone else, is already canceled
 *                    or contains publications of a frozen period (see isImportFrozen).
 * @throws PDOException If the cancellation failed, nothing is changed.
 */
function cancelImport(PDO $bdd, string $user, int $idLot):?array
{
    $deleted = 0;
    if (isImportFrozen($bdd, $idLot)) {
        return null;
    }

    $bdd->beginTransaction();
    try {
        $cancelled = prepareAndExecute($bdd,
            "UPDATE lotimport SET date_annulation = NOW()
             WHERE idlot = ? AND utilisateur = ? AND date_annulation IS NULL", [$idLot, $user])->rowCount();
        if ($cancelled === 0) {
            $bdd->rollBack();
            return null;
        }

        // Publications concernées (une ligne par personne rattachée)
        $publications = array_unique(prepareAndExecute($bdd, "DELETE FROM publicationutilisateur WHERE idlot = ? RETURNING idimport",
            [$idLot])->fetchAll(PDO::FETCH_COLUMN));

        foreach ($publications as $idPublication) {
            $deleted += prepareAndExecute($bdd,
                "DELETE FROM importpublication p
                 WHERE p.idimport = ? AND p.idlot IS NOT NULL
                   AND NOT EXISTS (SELECT 1 FROM publicationutilisateur pu WHERE pu.idimport = p.idimport)",
                [$idPublication])->rowCount();
        }
        $bdd->commit();
    }
    catch (PDOException $e) {
        $bdd->rollBack();
        throw $e;
    }
    return ["supprimees" => $deleted, "conservees" => count($publications) - $deleted];
}
