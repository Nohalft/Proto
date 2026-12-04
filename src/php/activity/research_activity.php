<?php
session_start();
require "../utils/bdd_connect.php";
require "../utils/user_utils.php";

/** @var PDO $bdd */

// États de la page (pour l'ajout d'un co-participant)
$state_default = 0;
$state_success = 1;          // Le co-participant a été ajouté
$state_missingRole = 2;      // Aucun rôle n'a été choisi pour le co-participant
$state_missingUser = 3;      // Aucun co-participant n'a été choisi
$state_alreadyLinked = 4;    // Le co-participant est déjà rattaché à l'activité
$state_notAllowed = 5;       // L'utilisateur n'a pas accès à cette activité

$username = $_SESSION["username"] ?? null;
$pageState = $state_default;

// Si personne n'est connecté, on renvoie vers la page de connexion (chemin à adapter si besoin)
if ($username == null) {
    header("Location: ../../index.php");
    exit();
}

// ---------------------------------------------------------------------
// 1. Récupération des filtres et du tri (envoyés en GET par le formulaire)
// ---------------------------------------------------------------------
$recherche = trim($_GET["recherche"] ?? "");
$type      = trim($_GET["type"] ?? "");
$date_min  = trim($_GET["date_min"] ?? "");
$date_max  = trim($_GET["date_max"] ?? "");
$statut    = trim($_GET["statut"] ?? "");
$tri       = trim($_GET["tri"] ?? "date_desc");

// On garde les filtres pour les remettre dans les liens "Voir"
$filtres = [
    "recherche" => $recherche,
    "type"      => $type,
    "date_min"  => $date_min,
    "date_max"  => $date_max,
    "statut"    => $statut,
    "tri"       => $tri
];
$lien_base = "research_activity.php?" . http_build_query($filtres);

// Activité sélectionnée (0 = aucune)
$id_activite = (int)($_GET["id_activite"] ?? 0);

// ---------------------------------------------------------------------
// 2. Traitement de l'ajout d'un co-participant (formulaire en POST)
// ---------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ajouter_participant"])) {
    $co_participant = trim($_POST["co_participant"] ?? "");
    $role_co        = trim($_POST["role_co"] ?? "");

    // Vérifie si l’utilisateur actuel modifie bien une de ses activités.
    $verif = prepareAndExecute($bdd,
        "SELECT idactivite FROM activiteutilisateur WHERE idactivite = ? AND utilisateur = ?",
        [$id_activite, $username]);

    if (!$verif->fetch()) {
        $pageState = $state_notAllowed;
    } elseif ($co_participant == "") {
        $pageState = $state_missingUser;
    } elseif ($role_co == "") {
        // Si aucun rôle n'est choisit on prévient l'utilisateur.
        $pageState = $state_missingRole;
    } else {
        // Vérifie si l’utilisateur choisit est déjà un co-participant.
        $dejaLie = prepareAndExecute($bdd,
            "SELECT utilisateur FROM activiteutilisateur WHERE idactivite = ? AND utilisateur = ?",
            [$id_activite, $co_participant]);

        if ($dejaLie->fetch()) {
            $pageState = $state_alreadyLinked;
        } else {
            // Associe le co-participant avec le rôle choisi
            prepareAndExecute($bdd,
                "INSERT INTO activiteutilisateur (idactivite, utilisateur, idattribut, typeattribut)
                 VALUES (?, ?, ?, 'participation')",
                [$id_activite, $co_participant, $role_co]);
            $pageState = $state_success;
        }
    }
}

// ---------------------------------------------------------------------
// 3. Liste des types (pour le filtre) et des rôles de participation
// ---------------------------------------------------------------------
// Liste des types.
// TODO: corriger système de typage
$list_types = $bdd->query("SELECT idcatalogue, categorie, nomtype FROM catalogue ORDER BY categorie, nomtype")
    ->fetchAll(PDO::FETCH_ASSOC);

//Liste des rôles de participation.
$roles_participation = $bdd->query("SELECT idattribut, nom FROM attribut WHERE typeattribut = 'participation' ORDER BY nom")
    ->fetchAll(PDO::FETCH_ASSOC);

// ---------------------------------------------------------------------
// 4. Recherche des activités de l'utilisateur (déclarées ou rattachées)
//    On construit la requête petit à petit selon les filtres remplis
// ---------------------------------------------------------------------
// Liste des activités auxquelles l’utilisateur est relié et leur statut actuel.
// TODO: corriger système de typage
// TODO: Remplacer le case par autre sinon les prof vont râler comme l'année dernière.
// TODO: Possiblement mette le statut dans la BDD mais la MaJ du statut serait dure a faire sans un bot qui tourne H24.
$sql = "SELECT a.idactivite, a.nomactivite, a.date_debut, a.date_fin, c.nomtype, c.categorie, att.nom AS role,
               CASE
                   WHEN a.date_fin IS NOT NULL AND a.date_fin < CURRENT_DATE THEN 'Terminée'
                   WHEN a.date_debut IS NOT NULL AND a.date_debut > CURRENT_DATE THEN 'À venir'
                   ELSE 'En cours'
               END AS statut
        FROM activite a
        JOIN catalogue c ON c.idcatalogue = a.type
        JOIN activiteutilisateur au ON au.idactivite = a.idactivite
        LEFT JOIN attribut att ON att.idattribut = au.idattribut AND att.typeattribut = au.typeattribut
        WHERE au.utilisateur = ?";
$params = [$username];

// Filtre : recherche dans le nom
if ($recherche != "") {
    $sql = $sql . " AND a.nomactivite ILIKE ?";
    $params[] = "%" . $recherche . "%";
}

// Filtre : type d'activité
if ($type != "") {
    $sql = $sql . " AND a.type = ?";
    $params[] = (int)$type;
}

// Filtre : période (sur la date de début)
if ($date_min != "") {
    $sql = $sql . " AND a.date_debut >= ?";
    $params[] = $date_min;
}
if ($date_max != "") {
    $sql = $sql . " AND a.date_debut <= ?";
    $params[] = $date_max;
}

// Filtre : statut
if ($statut == "en_cours") {
    $sql = $sql . " AND (a.date_debut IS NULL OR a.date_debut <= CURRENT_DATE)
                    AND (a.date_fin IS NULL OR a.date_fin >= CURRENT_DATE)";
} elseif ($statut == "termine") {
    $sql = $sql . " AND a.date_fin < CURRENT_DATE";
} elseif ($statut == "a_venir") {
    $sql = $sql . " AND a.date_debut > CURRENT_DATE";
}

// Tri : on ne met jamais directement $_GET dans le ORDER BY, on choisit parmi des valeurs connues
if ($tri == "date_asc") {
    $sql = $sql . " ORDER BY a.date_debut ASC NULLS LAST";
} elseif ($tri == "nom_asc") {
    $sql = $sql . " ORDER BY a.nomactivite ASC";
} elseif ($tri == "nom_desc") {
    $sql = $sql . " ORDER BY a.nomactivite DESC";
} elseif ($tri == "type_asc") {
    $sql = $sql . " ORDER BY c.nomtype ASC, a.date_debut DESC NULLS LAST";
} else {
    $tri = "date_desc";
    $sql = $sql . " ORDER BY a.date_debut DESC NULLS LAST";
}

$liste_activites = prepareAndExecute($bdd, $sql, $params)->fetchAll(PDO::FETCH_ASSOC);

// ---------------------------------------------------------------------
// 5. Activité sélectionnée : détails, participants, personnes ajoutables
// ---------------------------------------------------------------------
$activite_choisie = null;
$participants = [];
$personnes_disponibles = [];

if ($id_activite > 0) {
    // Liste des activités auxquelles l’utilisateur est relié.
    $activite_choisie = prepareAndExecute($bdd, // TODO: corriger système de typage
        "SELECT a.*, c.nomtype, c.categorie
         FROM activite a
         JOIN catalogue c ON c.idcatalogue = a.type
         JOIN activiteutilisateur au ON au.idactivite = a.idactivite
         WHERE a.idactivite = ? AND au.utilisateur = ?",
        [$id_activite, $username])->fetch(PDO::FETCH_ASSOC);

    if ($activite_choisie) {
        // Liste des participants à l’activité.
        $participants = prepareAndExecute($bdd,
            "SELECT fp.utilisateur, fp.nom, fp.prenom, att.nom AS role
             FROM activiteutilisateur au
             JOIN fichepersonnel fp ON fp.utilisateur = au.utilisateur
             LEFT JOIN attribut att ON att.idattribut = au.idattribut AND att.typeattribut = au.typeattribut
             WHERE au.idactivite = ?
             ORDER BY fp.nom, fp.prenom",
            [$id_activite])->fetchAll(PDO::FETCH_ASSOC);

        // Liste des personnes ne participant pas encore à l’activité.
        $personnes_disponibles = prepareAndExecute($bdd,
            "SELECT utilisateur, nom, prenom FROM fichepersonnel
             WHERE actif = TRUE
               AND utilisateur NOT IN (SELECT utilisateur FROM activiteutilisateur WHERE idactivite = ?)
             ORDER BY nom, prenom",
            [$id_activite])->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $pageState = $state_notAllowed;
    }
}

// Petite fonction pour afficher une date au format jj/mm/aaaa
function afficherDate($date) {
    if ($date == null) {
        return "Non spécifiée";
    }
    return date("d/m/Y", strtotime($date));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Mes activités</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
</head>

<body class="bg-color-wh d-flex flex-1 flex-column">
<?php include "../utils/main_header.html"; ?>

<h1 class="txt-center">Mes activités</h1>

<section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
    <div class="horizontal-placeholder"></div>
    <div class="vertical-placeholder"></div>

    <nav id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
        <h2 class="txt-center">Navigation</h2>

        <a class='link-1 txt-color-bk' href='declare_activity.php'>Déclarer une activité</a>
        <a class='link-1 txt-color-bk' href='modify_activity.php'>Modifier une activité</a>
        <a class='link-1 txt-color-bk' href='research_activity.php'>Réinitialiser la recherche</a>

        <h2 class="txt-center">Informations</h2>

        <p><?= count($liste_activites) ?> activité(s) trouvée(s)</p>
        <?php
        if ($pageState == $state_success) {
            echo "<p>Co-participant ajouté !</p>";
        } elseif ($pageState == $state_missingRole) {
            echo "<p>Vous avez oublié de choisir un rôle pour le co-participant. Merci de l'ajouter.</p>";
        } elseif ($pageState == $state_missingUser) {
            echo "<p>Veuillez choisir un co-participant</p>";
        } elseif ($pageState == $state_alreadyLinked) {
            echo "<p>Cette personne participe déjà à l'activité</p>";
        } elseif ($pageState == $state_notAllowed) {
            echo "<p>Vous n'avez pas accès à cette activité</p>";
        }
        ?>
    </nav>

    <div class="vertical-placeholder"></div>

    <section class="bg-color-wh d-flex flex-center flex-column display">

        <!-- ===================== Filtres et tri ===================== -->
        <article class="bg-color-lg d-flex flex-center flex-column sub-display">
            <h2>Rechercher, filtrer et trier</h2>

            <form action="research_activity.php" method="get">
                <div>
                    <label>Nom de l'activité :
                        <input type="text" name="recherche" value="<?= htmlspecialchars($recherche) ?>" placeholder="ex. thèse">
                    </label>
                </div>

                <div>
                    <label>Type d'activité :
                        <select name="type">
                            <option value="">-- Tous les types --</option>
                            <?php
                            $categorie_courante = "";
                            foreach ($list_types as $t) {
                                // On ouvre un nouveau groupe à chaque changement de catégorie
                                if ($t["categorie"] != $categorie_courante) {
                                    if ($categorie_courante != "") {
                                        echo "</optgroup>";
                                    }
                                    $categorie_courante = $t["categorie"];
                                    echo '<optgroup label="' . htmlspecialchars($categorie_courante) . '">';
                                }
                                ?>
                                <option value="<?= $t["idcatalogue"] ?>" <?= ($type == $t["idcatalogue"]) ? "selected" : "" ?>>
                                    <?= htmlspecialchars($t["nomtype"]) ?>
                                </option>
                                <?php
                            }
                            if ($categorie_courante != "") {
                                echo "</optgroup>";
                            }
                            ?>
                        </select>
                    </label>
                </div>

                <div>
                    <label>Début entre le :
                        <input type="date" name="date_min" value="<?= htmlspecialchars($date_min) ?>">
                    </label>
                    <label>et le :
                        <input type="date" name="date_max" value="<?= htmlspecialchars($date_max) ?>">
                    </label>
                </div>

                <div>
                    <label>Statut :
                        <select name="statut">
                            <option value="">-- Tous --</option>
                            <option value="en_cours" <?= ($statut == "en_cours") ? "selected" : "" ?>>En cours</option>
                            <option value="termine" <?= ($statut == "termine") ? "selected" : "" ?>>Terminée</option>
                            <option value="a_venir" <?= ($statut == "a_venir") ? "selected" : "" ?>>À venir</option>
                        </select>
                    </label>
                </div>

                <div>
                    <label>Trier par :
                        <select name="tri">
                            <option value="date_desc" <?= ($tri == "date_desc") ? "selected" : "" ?>>Date (plus récente d'abord)</option>
                            <option value="date_asc" <?= ($tri == "date_asc") ? "selected" : "" ?>>Date (plus ancienne d'abord)</option>
                            <option value="nom_asc" <?= ($tri == "nom_asc") ? "selected" : "" ?>>Nom (A → Z)</option>
                            <option value="nom_desc" <?= ($tri == "nom_desc") ? "selected" : "" ?>>Nom (Z → A)</option>
                            <option value="type_asc" <?= ($tri == "type_asc") ? "selected" : "" ?>>Type</option>
                        </select>
                    </label>
                </div>

                <button type="submit">Rechercher</button>
            </form>

            <div class="horizontal-placeholder"></div>
        </article>

        <!-- ===================== Liste des activités ===================== -->
        <article class="bg-color-lg d-flex flex-center flex-column sub-display">
            <h2>Résultats</h2>

            <?php if (count($liste_activites) == 0): ?>
                <!-- CA 2 : aucune activité ne correspond -->
                <p>Aucune activité ne correspond aux critères recherchés.</p>
            <?php else: ?>
                <!-- CA 1 : les activités correspondantes, dans l'ordre demandé -->
                <table>
                    <tr>
                        <th>Nom</th>
                        <th>Type</th>
                        <th>Début</th>
                        <th>Fin</th>
                        <th>Statut</th>
                        <th>Mon rôle</th>
                        <th></th>
                    </tr>
                    <?php foreach ($liste_activites as $act): ?>
                        <tr>
                            <td><?= htmlspecialchars($act["nomactivite"]) ?></td>
                            <td><?= htmlspecialchars($act["nomtype"]) ?></td>
                            <td><?= afficherDate($act["date_debut"]) ?></td>
                            <td><?= afficherDate($act["date_fin"]) ?></td>
                            <td><?= htmlspecialchars($act["statut"]) ?></td>
                            <td><?= htmlspecialchars($act["role"] ?? "Non renseigné") ?></td>
                            <td>
                                <a class="link-1 txt-color-bk" href="<?= htmlspecialchars($lien_base . "&id_activite=" . $act["idactivite"]) ?>">Voir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>

            <div class="horizontal-placeholder"></div>
        </article>

        <!-- ===================== Détail de l'activité choisie ===================== -->
        <?php if ($activite_choisie): ?>
            <article class="bg-color-lg d-flex flex-center flex-column sub-display">
                <h2>Récapitulatif de l'activité</h2>

                <div>
                    <p><strong>Numéro d'activité (ID) :</strong> <?= htmlspecialchars($activite_choisie["idactivite"]) ?></p>
                    <p><strong>Nom de l'activité :</strong> <?= htmlspecialchars($activite_choisie["nomactivite"]) ?></p>
                    <p><strong>Type d'activité :</strong> <?= htmlspecialchars($activite_choisie["nomtype"]) ?></p>
                    <p><strong>Catégorie :</strong> <?= htmlspecialchars($activite_choisie["categorie"]) ?></p>
                    <p><strong>Date de début :</strong> <?= afficherDate($activite_choisie["date_debut"]) ?></p>
                    <p><strong>Date de fin :</strong> <?= afficherDate($activite_choisie["date_fin"]) ?></p>

                    <?php if (!is_null($activite_choisie["tauxencadrement"])): ?>
                        <p><strong>Taux d'encadrement :</strong> <?= htmlspecialchars($activite_choisie["tauxencadrement"]) ?>%</p>
                    <?php endif; ?>

                    <?php if (!empty($activite_choisie["nomcodirecteur"])): ?>
                        <p><strong>Co-directeur :</strong> <?= htmlspecialchars($activite_choisie["nomcodirecteur"]) ?></p>
                        <p><strong>Taux du co-directeur :</strong> <?= htmlspecialchars($activite_choisie["tauxcodirecteur"] ?? "0") ?>%</p>
                    <?php endif; ?>

                    <?php if (!empty($activite_choisie["modefinancement"])): ?>
                        <p><strong>Financement / Source / Organisme :</strong> <?= htmlspecialchars($activite_choisie["modefinancement"]) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($activite_choisie["productionscientifique"])): ?>
                        <p><strong>Production scientifique / Description :</strong><br><?= nl2br(htmlspecialchars($activite_choisie["productionscientifique"])) ?></p>
                    <?php endif; ?>

                    <p><strong>Participants :</strong></p>
                    <ul>
                        <?php foreach ($participants as $p): ?>
                            <li>
                                <?= htmlspecialchars($p["prenom"] . " " . $p["nom"]) ?>
                                (<?= htmlspecialchars($p["role"] ?? "Rôle non renseigné") ?>)
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <h2>Rattacher un co-participant</h2>

                <?php if (count($personnes_disponibles) == 0): ?>
                    <p>Tous les membres actifs participent déjà à cette activité.</p>
                <?php else: ?>
                    <form action="<?= htmlspecialchars($lien_base . "&id_activite=" . $activite_choisie["idactivite"]) ?>" method="post">
                        <div>
                            <label>Co-participant :
                                <select name="co_participant">
                                    <option value="">-- Choisir une personne --</option>
                                    <?php foreach ($personnes_disponibles as $pers): ?>
                                        <option value="<?= htmlspecialchars($pers["utilisateur"]) ?>" <?= (isset($_POST["co_participant"]) && $_POST["co_participant"] === $pers["utilisateur"]) ? "selected" : "" ?>>
                                            <?= htmlspecialchars($pers["nom"] . " " . $pers["prenom"]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </div>

                        <div>
                            <label>Son rôle dans l'activité :
                                <select name="role_co">
                                    <option value="">-- Choisir un rôle --</option>
                                    <?php foreach ($roles_participation as $role): ?>
                                        <option value="<?= htmlspecialchars($role["idattribut"]) ?>" <?= (isset($_POST["role_co"]) && $_POST["role_co"] === $role["idattribut"]) ? "selected" : "" ?>>
                                            <?= htmlspecialchars($role["nom"]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <?php if ($pageState == $state_missingRole): ?>
                                <p>Vous avez oublié de mettre un rôle, merci de l'ajouter.</p>
                            <?php endif; ?>
                        </div>

                        <button type="submit" name="ajouter_participant" value="1">Ajouter le co-participant</button>
                    </form>
                <?php endif; ?>

                <div class="horizontal-placeholder"></div>
            </article>
        <?php endif; ?>

    </section>

    <div class="vertical-placeholder"></div>
</section>

<?php include "../utils/main_footer.html"; ?>
</body>
</html>