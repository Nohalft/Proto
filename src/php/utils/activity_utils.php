<?php
/**
 * Méthodes utilisées par les pages du dossier "activity".
 * (catalog, declare_activity, form_declare_activity, modify_activity,
 *  modify_cat_typeact, report_activity, research_activity)
 */
require_once __DIR__ . "/bdd_connect.php";
require_once __DIR__ . "/general_utils.php";

// =====================================================================
// CATALOGUE : catégories et types
// =====================================================================

/**
 * Get the list of names of activity's category.
 * @param PDO $bdd The connection to the database.
 * @return array The list of names.
 */
function getCategoryNames(PDO $bdd):array
{
    $rtn = array();
    foreach (getActivityCategory($bdd) as $cat) {
        $rtn[] = $cat['nom'];
    }
    return $rtn;
}

/**
 * Get a category's id from its name (case-insensitive).
 * @param PDO $bdd The connection to the database.
 * @param string $name The category's name.
 * @return string|null The category's id, null if it doesn't exist.
 */
function getCategoryByName(PDO $bdd, string $name):?string
{
    $id = prepareAndExecute($bdd,"SELECT idcategorie FROM categorie WHERE LOWER(nom) = LOWER(?)", [$name])->fetchColumn();
    return $id === false ? null : $id;
}

/**
 * Get a category's name from its id.
 * @param PDO $bdd The connection to the database.
 * @param string $id The category's id.
 * @return string|null The category's name, null if it doesn't exist.
 */
function getCategoryByID(PDO $bdd, string $id):?string
{
    $name = prepareAndExecute($bdd,"SELECT nom FROM categorie WHERE idcategorie = ?", [$id])->fetchColumn();
    return $name === false ? null : $name;
}

/**
 * Get the category which the type is associated with.
 * @param PDO $bdd The connection to the database.
 * @param string $type The type's ID.
 * @return string|null The category's ID, null if the type isn't in the catalogue.
 */
function getCategorieByType(PDO $bdd, string $type):?string
{
    $id = prepareAndExecute($bdd,"SELECT idcategorie FROM catalogue WHERE idtype = ?", [$type])->fetchColumn();
    return $id === false ? null : $id;
}

/**
 * Get the list of names of activity's type.
 * @param PDO $bdd The connection to the database.
 * @return array The list of names.
 */
function getTypeNames(PDO $bdd):array
{
    $rtn = array();
    foreach (getActivityType($bdd) as $type) {
        $rtn[] = $type['nom'];
    }
    return $rtn;
}

/**
 * Get a type's id from its name (case-insensitive).
 * @param PDO $bdd The connection to the database.
 * @param string $name The type's name.
 * @return string|null The type's id, null if it doesn't exist.
 */
function getTypeByName(PDO $bdd, string $name):?string
{
    return prepareAndExecute($bdd,"SELECT idtype FROM type WHERE LOWER(nom) = LOWER(?)", [$name])->fetchColumn() ?: null;
}

/**
 * Get a type's name from its id.
 * @param PDO $bdd The connection to the database.
 * @param string $id The type's id.
 * @return string|null The type's name, null if it doesn't exist.
 */
function getTypeById(PDO $bdd, string $id):?string
{
    return prepareAndExecute($bdd,"SELECT nom FROM type WHERE idtype = ?", [$id])->fetchColumn() ?: null;
}

function getTypesByCategorie(PDO $bdd, string $idCategorie): array {
    return prepareAndExecute($bdd,
        "SELECT t.idtype, t.nom FROM Type t
               JOIN Catalogue c USING (idtype)
               WHERE c.idcategorie = ? ORDER BY t.nom",
              [$idCategorie])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * @deprecated Marked for deletion
 * Get all the types associated with a category.
 * @param PDO $bdd The connection to the database.
 * @param string $cat The category's ID.
 * @return array The types' IDs (list of strings).
 */
function getTypeByCategorie(PDO $bdd, string $cat):array
{
    return prepareAndExecute($bdd,"SELECT DISTINCT idtype FROM catalogue WHERE idcategorie = ? ORDER BY idtype", [$cat])
        ->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Get the names of all the types associated with a category.
 * @param PDO $bdd The connection to the database.
 * @param string $cat The category's ID.
 * @return array The types' names (list of strings).
 */
function getTypeNamesByCategorie(PDO $bdd, string $cat):array
{
    $rtn = array();
    foreach (getTypesByCategorie($bdd, $cat) as $type) {
        $rtn[] = getTypeById($bdd, $type["idtype"]);
    }
    return $rtn;
}

/**
 * Get the catalogue's entry of a category / type couple.
 * @param PDO $bdd The connection to the database.
 * @param string $cat The category's ID.
 * @param string $type The type's ID.
 * @return array|null The entry ('idcatalogue', 'idcategorie', 'idtype'), null if it doesn't exist.
 */
function getCatalogueEntry(PDO $bdd, string $cat, string $type):?array
{
    $entry = prepareAndExecute($bdd,"SELECT * FROM catalogue WHERE idcategorie = ? AND idtype = ?", [$cat, $type])
        ->fetch(PDO::FETCH_ASSOC);
    return $entry === false ? null : $entry;
}

/**
 * Get the catalogue's entry of a category / type couple.
 * @param PDO $bdd The connection to the database.
 * @param string $catalogueID The catalogue's ID.
 * @return array|null The entry ('idcatalogue', 'idcategorie', 'idtype'), null if it doesn't exist.
 */
function getCatalogueEntryById(PDO $bdd, string $catalogueID):?array
{
    $entry = prepareAndExecute($bdd,"SELECT * FROM catalogue WHERE idcatalogue = ?", [$catalogueID])
        ->fetch(PDO::FETCH_ASSOC);
    return $entry === false ? null : $entry;
}

/**
 * Get the whole catalogue with the names of the categories and types, sorted by category then type.
 * @param PDO $bdd The connection to the database.
 * @return array The entries ('idcatalogue', 'categorie', 'nomtype').
 */
function getCatalogue(PDO $bdd):array
{
    return $bdd->query("SELECT c.idcatalogue, cat.nom AS categorie, t.nom AS nomtype
                        FROM catalogue c
                        JOIN categorie cat ON cat.idcategorie = c.idcategorie
                        JOIN type t ON t.idtype = c.idtype
                        ORDER BY cat.nom, t.nom")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Generate a free id (5 characters max) for a new category or type from its name.
 * Ex : "Brevet européen" -> "BREVE", then "BREV2", "BREV3"... if already taken.
 * @param PDO $bdd The connection to the database.
 * @param string $table 'categorie' or 'type'.
 * @param string $name The name of the new element.
 * @return string The new id.
 */
function generateCatalogId(PDO $bdd, string $table, string $name):string
{
    $column = match ($table) {
        "categorie" => "idcategorie",
        "type" => "idtype",
        default => throw new InvalidArgumentException("Table inconnue : $table"),
    };
    $exists = fn(string $id) => prepareAndExecute($bdd, "SELECT 1 FROM $table WHERE $column = ?", [$id])->fetchColumn() !== false;

    $base = mb_strtoupper(mb_substr(preg_replace('/\s+/u', '', $name), 0, 5));
    if (!$exists($base)) {
        return $base;
    }
    for ($n = 2; ; $n++) {
        $id = mb_substr($base, 0, 5 - strlen((string)$n)) . $n;
        if (!$exists($id)) {
            return $id;
        }
    }
}

/**
 * Add a new category.
 * @param PDO $bdd The connection to the database.
 * @param string $name The category's name.
 * @return string The id of the new category.
 */
function addCategory(PDO $bdd, string $name):string
{
    $id = generateCatalogId($bdd, "categorie", $name);
    prepareAndExecute($bdd, "INSERT INTO categorie (idcategorie, nom) VALUES (?, ?)", [$id, $name]);
    return $id;
}

/**
 * Add a new type.
 * @param PDO $bdd The connection to the database.
 * @param string $name The type's name.
 * @return string The id of the new type.
 */
function addType(PDO $bdd, string $name):string
{
    $id = generateCatalogId($bdd, "type", $name);
    prepareAndExecute($bdd, "INSERT INTO type (idtype, nom) VALUES (?, ?)", [$id, $name]);
    return $id;
}

/**
 * Add a new entry to the catalogue (associate a type to a category).
 * @param PDO $bdd The connection to the database.
 * @param string $cat The category's ID.
 * @param string $type The type's ID.
 * @return int The id of the new catalogue's entry.
 */
function addCatalogueEntry(PDO $bdd, string $cat, string $type):int
{
    return (int) prepareAndExecute($bdd, "INSERT INTO catalogue (idcategorie, idtype) VALUES (?, ?) RETURNING idcatalogue",
        [$cat, $type])->fetchColumn();
}

/**
 * Rename a category.
 * @param PDO $bdd The connection to the database.
 * @param string $cat The category's ID.
 * @param string $name The new name.
 * @return void
 */
function updateCategoryName(PDO $bdd, string $cat, string $name):void
{
    prepareAndExecute($bdd, "UPDATE categorie SET nom = ? WHERE idcategorie = ?", [$name, $cat]);
}

/**
 * Rename a type.
 * @param PDO $bdd The connection to the database.
 * @param string $type The type's ID.
 * @param string $name The new name.
 * @return void
 */
function updateTypeName(PDO $bdd, string $type, string $name):void
{
    prepareAndExecute($bdd, "UPDATE type SET nom = ? WHERE idtype = ?", [$name, $type]);
}

// =====================================================================
// ACTIVITÉS
// =====================================================================

/** Base of the queries returning an activity with the names of its type and category. */
const ACTIVITY_SELECT = "SELECT a.*, t.nom AS nomtype, cat.nom AS categorie
                         FROM activite a
                         JOIN catalogue c ON c.idcatalogue = a.idcatalogue
                         JOIN type t ON t.idtype = c.idtype
                         JOIN categorie cat ON cat.idcategorie = c.idcategorie";

/**
 * Get an activity with the names of its type and category.
 * @param PDO $bdd The connection to the database.
 * @param int $idActivite The activity's ID.
 * @param string|null $user If specified, the activity is only returned if this User participates in it (confirmed).
 * @return array|null All the activity's columns + 'nomtype' and 'categorie', null if not found.
 */
function getActivity(PDO $bdd, int $idActivite, ?string $user = null):?array
{
    if (!$user) {
        $activity = prepareAndExecute($bdd, ACTIVITY_SELECT . " WHERE a.idactivite = ?", [$idActivite])->fetch(PDO::FETCH_ASSOC);
    } else {
        $activity = prepareAndExecute($bdd, ACTIVITY_SELECT . "
             JOIN activiteutilisateur au ON au.idactivite = a.idactivite
             WHERE a.idactivite = ? AND au.utilisateur = ? AND au.confirme", [$idActivite, $user])->fetch(PDO::FETCH_ASSOC);
    }
    return $activity === false ? null : $activity;
}

/**
 * Check if an activity with the same name and the same catalogue's entry was already declared
 * by a member of the specified structure.
 * @param PDO $bdd The connection to the database.
 * @param string $name The activity's name.
 * @param string $structureName The structure's name.
 * @param int $idCatalogue The catalogue's entry of the activity.
 * @return bool
 */
function activityExists(PDO $bdd, string $name, string $structureName, int $idCatalogue):bool
{
    return prepareAndExecute($bdd,
        "SELECT 1 FROM activite a
         JOIN activiteutilisateur au ON au.idactivite = a.idactivite
         JOIN rattachement r ON r.utilisateur = au.utilisateur
         JOIN structure s ON s.idstructure = r.structure
         WHERE a.nomactivite = ? AND s.nom = ? AND a.idcatalogue = ?",
        [$name, $structureName, $idCatalogue])->fetchColumn() !== false;
}

/**
 * Add a new activity.
 * @param PDO $bdd The connection to the database.
 * @param int $idCatalogue The catalogue's entry (category / type) of the activity.
 * @param string $name The activity's name.
 * @param string|null $dateDebut The start date (YYYY-MM-DD).
 * @param string|null $dateFin The end date (YYYY-MM-DD).
 * @param int|null $tauxEncadrement Supervision rate (%), doctoral supervision only.
 * @param string|null $nomCoDirecteur Co-director's name, doctoral supervision only.
 * @param int|null $tauxCoDirecteur Co-director's rate (%), doctoral supervision only.
 * @param string|null $productionScientifique Scientific production / description.
 * @param string|null $modeFinancement Funding / source / organisation.
 * @return array|null The new activity (all its columns), null if the insertion failed.
 */
function addActivity(PDO $bdd, int $idCatalogue, string $name, ?string $dateDebut = null, ?string $dateFin = null,
                     ?int $tauxEncadrement = null, ?string $nomCoDirecteur = null, ?int $tauxCoDirecteur = null,
                     ?string $productionScientifique = null, ?string $modeFinancement = null):?array
{
    $activity = prepareAndExecute($bdd,
        "INSERT INTO activite (idcatalogue, nomactivite, date_debut, date_fin, tauxencadrement, nomcodirecteur,
                               tauxcodirecteur, productionscientifique, modefinancement)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING *",
        [$idCatalogue, $name, $dateDebut, $dateFin, $tauxEncadrement, $nomCoDirecteur,
         $tauxCoDirecteur, $productionScientifique, $modeFinancement])->fetch(PDO::FETCH_ASSOC);
    return $activity === false ? null : $activity;
}

/**
 * Update all the editable fields of an activity.
 * @param PDO $bdd The connection to the database.
 * @param int $idActivite The activity's ID.
 * @param string $name The activity's name.
 * @param string|null $dateDebut The start date (YYYY-MM-DD).
 * @param string|null $dateFin The end date (YYYY-MM-DD).
 * @param int|null $tauxEncadrement Supervision rate (%).
 * @param string|null $nomCoDirecteur Co-director's name.
 * @param int|null $tauxCoDirecteur Co-director's rate (%).
 * @param string|null $modeFinancement Funding / source / organisation.
 * @param string|null $productionScientifique Scientific production / description.
 * @return void
 */
function updateActivity(PDO $bdd, int $idActivite, string $name, ?string $dateDebut, ?string $dateFin,
                        ?int $tauxEncadrement, ?string $nomCoDirecteur, ?int $tauxCoDirecteur,
                        ?string $modeFinancement, ?string $productionScientifique):void
{
    prepareAndExecute($bdd,
        "UPDATE activite
         SET nomactivite = ?, date_debut = ?, date_fin = ?, tauxencadrement = ?, nomcodirecteur = ?,
             tauxcodirecteur = ?, modefinancement = ?, productionscientifique = ?
         WHERE idactivite = ?",
        [$name, $dateDebut, $dateFin, $tauxEncadrement, $nomCoDirecteur,
         $tauxCoDirecteur, $modeFinancement, $productionScientifique, $idActivite]);
}

/**
 * Get the list of all the activities of a User.
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @return array The activities ('idactivite', 'nomactivite', 'nomtype', 'categorie').
 */
function getUserActivities(PDO $bdd, string $user):array
{
    return prepareAndExecute($bdd,
        "SELECT au.utilisateur, a.idactivite, a.nomactivite, t.nom AS nomtype, cat.nom AS categorie, au.idattribut
         FROM activite a
         JOIN activiteutilisateur au ON au.idactivite = a.idactivite
         JOIN catalogue c ON c.idcatalogue = a.idcatalogue
         JOIN type t ON t.idtype = c.idtype
         JOIN categorie cat ON cat.idcategorie = c.idcategorie
         WHERE au.utilisateur = ? AND au.confirme
         ORDER BY a.nomactivite",
        [$user])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get the activities of a User which took place (even partially) during a period :
 * they start before the end of the period AND they don't end before its start
 * (date_fin NULL = one-off or still ongoing activity).
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param string $periodStart Start of the period (YYYY-MM-DD).
 * @param string $periodEnd End of the period (YYYY-MM-DD).
 * @return array The activities with 'nomtype', 'categorie' and the User's 'role', sorted by category then date.
 */
function getUserActivitiesOnPeriod(PDO $bdd, string $user, string $periodStart, string $periodEnd):array
{
    return prepareAndExecute($bdd,
        "SELECT a.nomactivite, a.date_debut, a.date_fin, a.tauxencadrement, a.nomcodirecteur,
                a.tauxcodirecteur, a.modefinancement, a.productionscientifique,
                t.nom AS nomtype, cat.nom AS categorie, att.nom AS role
         FROM activite a
         JOIN activiteutilisateur au ON au.idactivite = a.idactivite
         JOIN catalogue c ON c.idcatalogue = a.idcatalogue
         JOIN type t ON t.idtype = c.idtype
         JOIN categorie cat ON cat.idcategorie = c.idcategorie
         LEFT JOIN attribut att ON att.idattribut = au.idattribut AND att.typeattribut = au.typeattribut
         WHERE au.utilisateur = ?
           AND au.confirme
           AND a.date_debut <= ?
           AND (a.date_fin IS NULL OR a.date_fin >= ?)
         ORDER BY cat.nom, a.date_debut",
        [$user, $periodEnd, $periodStart])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Search in the activities of a User, with filters and sorting.
 * The 'statut' of an activity is computed from its dates ('Terminée', 'À venir' or 'En cours').
 * @param PDO $bdd The connection to the database.
 * @param string $user The User's ID.
 * @param string $search Text to look for in the activity's name ("" = no filter).
 * @param int|null $idCatalogue Catalogue's entry (type) of the activity (null = no filter).
 * @param string $dateMin Minimum start date, YYYY-MM-DD ("" = no filter).
 * @param string $dateMax Maximum start date, YYYY-MM-DD ("" = no filter).
 * @param string $status 'en_cours', 'termine', 'a_venir' or "" (no filter).
 * @param string $sort 'date_desc' (default), 'date_asc', 'nom_asc', 'nom_desc' or 'type_asc'.
 * @return array The activities ('idactivite', 'nomactivite', 'date_debut', 'date_fin', 'nomtype', 'categorie', 'role', 'statut').
 */
function searchUserActivities(PDO $bdd, string $user, string $search = "", ?int $idCatalogue = null,
                              string $dateMin = "", string $dateMax = "", string $status = "",
                              string $sort = "date_desc"):array
{
    // TODO: Remplacer le case par autre sinon les prof vont râler comme l'année dernière.
    // TODO: Possiblement mette le statut dans la BDD mais la MaJ du statut serait dure a faire sans un bot qui tourne H24.
    $sql = "SELECT a.idactivite, a.nomactivite, a.date_debut, a.date_fin, t.nom AS nomtype, cat.nom AS categorie, att.nom AS role,
                   CASE
                       WHEN a.date_fin IS NOT NULL AND a.date_fin < CURRENT_DATE THEN 'Terminée'
                       WHEN a.date_debut IS NOT NULL AND a.date_debut > CURRENT_DATE THEN 'À venir'
                       ELSE 'En cours'
                   END AS statut
            FROM activite a
            JOIN catalogue c ON c.idcatalogue = a.idcatalogue
            JOIN type t ON t.idtype = c.idtype
            JOIN categorie cat ON cat.idcategorie = c.idcategorie
            JOIN activiteutilisateur au ON au.idactivite = a.idactivite
            LEFT JOIN attribut att ON att.idattribut = au.idattribut AND att.typeattribut = au.typeattribut
            WHERE au.utilisateur = ? AND au.confirme";
    $params = [$user];

    // Filtre : recherche dans le nom
    if ($search != "") {
        $sql .= " AND a.nomactivite ILIKE ?";
        $params[] = "%" . $search . "%";
    }

    // Filtre : type d'activité (entrée du catalogue)
    if ($idCatalogue !== null) {
        $sql .= " AND a.idcatalogue = ?";
        $params[] = $idCatalogue;
    }

    // Filtre : période (sur la date de début)
    if ($dateMin != "") {
        $sql .= " AND a.date_debut >= ?";
        $params[] = $dateMin;
    }
    if ($dateMax != "") {
        $sql .= " AND a.date_debut <= ?";
        $params[] = $dateMax;
    }

    // Filtre : statut
    if ($status == "en_cours") {
        $sql .= " AND (a.date_debut IS NULL OR a.date_debut <= CURRENT_DATE)
                  AND (a.date_fin IS NULL OR a.date_fin >= CURRENT_DATE)";
    } elseif ($status == "termine") {
        $sql .= " AND a.date_fin < CURRENT_DATE";
    } elseif ($status == "a_venir") {
        $sql .= " AND a.date_debut > CURRENT_DATE";
    }

    // Tri : jamais de valeur brute venant de l'utilisateur dans le ORDER BY, on choisit parmi des valeurs connues
    $sql .= match ($sort) {
        "date_asc" => " ORDER BY a.date_debut ASC NULLS LAST",
        "nom_asc"  => " ORDER BY a.nomactivite ASC",
        "nom_desc" => " ORDER BY a.nomactivite DESC",
        "type_asc" => " ORDER BY t.nom ASC, a.date_debut DESC NULLS LAST",
        default    => " ORDER BY a.date_debut DESC NULLS LAST",
    };

    return prepareAndExecute($bdd, $sql, $params)->fetchAll(PDO::FETCH_ASSOC);
}

// =====================================================================
// PARTICIPANTS D'UNE ACTIVITÉ
// =====================================================================

/**
 * Check if a User participates in an activity.
 * @param PDO $bdd The connection to the database.
 * @param int $idActivite The activity's ID.
 * @param string $user The User's ID.
 * @param bool $includePending Also count a User who hasn't accepted the invitation yet.
 * @return bool
 */
function isActivityParticipant(PDO $bdd, int $idActivite, string $user, bool $includePending = false):bool
{
    return prepareAndExecute($bdd, "SELECT 1 FROM activiteutilisateur WHERE idactivite = ? AND utilisateur = ?"
        . ($includePending ? "" : " AND confirme"), [$idActivite, $user])->fetchColumn() !== false;
}

/**
 * Associate a User to an activity with a participation role.
 * @param PDO $bdd The connection to the database.
 * @param int $idActivite The activity's ID.
 * @param string $user The User's ID.
 * @param string|null $role The participation's ID (Attribut of type 'participation'), null if not specified.
 * @param string|null $invitedBy The User adding this participant, who stays pending until they accept.
 *                               Null if the User declares their own participation.
 * @return void
 */
function addActivityParticipant(PDO $bdd, int $idActivite, string $user, ?string $role, ?string $invitedBy = null):void
{
    prepareAndExecute($bdd,
        "INSERT INTO activiteutilisateur (idactivite, utilisateur, idattribut, typeattribut, confirme, invitepar)
         VALUES (?, ?, ?, 'participation', ?, ?)",
        [$idActivite, $user, $role, $invitedBy === null ? "true" : "false", $invitedBy]);
}

/**
 * Get the name of a participation role.
 * @param PDO $bdd The connection to the database.
 * @param string $id The participation's ID.
 * @return string|null The participation's name, null if it doesn't exist.
 */
function getParticipationName(PDO $bdd, string $id):?string
{
    $name = prepareAndExecute($bdd, "SELECT nom FROM attribut WHERE idattribut = ? AND typeattribut = 'participation'", [$id])
        ->fetchColumn();
    return $name === false ? null : $name;
}

/**
 * Get the list of the participants of an activity.
 * @param PDO $bdd The connection to the database.
 * @param int $idActivite The activity's ID.
 * @return array The participants ('utilisateur', 'nom', 'prenom', 'role', 'confirme'), sorted by name.
 */
function getActivityParticipants(PDO $bdd, int $idActivite):array
{
    return prepareAndExecute($bdd,
        "SELECT fp.utilisateur, fp.nom, fp.prenom, att.nom AS role, au.confirme
         FROM activiteutilisateur au
         JOIN fichepersonnel fp ON fp.utilisateur = au.utilisateur
         LEFT JOIN attribut att ON att.idattribut = au.idattribut AND att.typeattribut = au.typeattribut
         WHERE au.idactivite = ?
         ORDER BY fp.nom, fp.prenom",
        [$idActivite])->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get the list of the active Users who don't participate in an activity yet.
 * @param PDO $bdd The connection to the database.
 * @param int $idActivite The activity's ID.
 * @return array The Users ('utilisateur', 'nom', 'prenom'), sorted by name.
 */
function getUsersNotInActivity(PDO $bdd, int $idActivite):array
{
    return prepareAndExecute($bdd,
        "SELECT utilisateur, nom, prenom FROM fichepersonnel
         WHERE actif = TRUE
           AND utilisateur NOT IN (SELECT utilisateur FROM activiteutilisateur WHERE idactivite = ?)
         ORDER BY nom, prenom",
        [$idActivite])->fetchAll(PDO::FETCH_ASSOC);
}
