<?php
session_start();
require "../utils/bdd_connect.php";
require "../utils/user_utils.php";

/** @var PDO $bdd */

// États de la page
$state_default = 0;
$state_EmptyInputFormat = 1; // Un champ obligatoire non renseigné
$state_duplicateIssue = 2;   // L'activité génère un doublon
$state_success = 3;          // L'activité est déclarée et ajoutée dans la base de données

$username = $_SESSION["username"] ?? null;
$pageState = $state_default;

// Données transmises depuis declare_activity.php
$type_activite = trim($_POST["type_activite"] ?? "");
$nom_groupe    = trim($_POST["nom_groupe"] ?? "");
$nom_activite  = trim($_POST["nom_activite"] ?? "");

// Redirection si les paramètres essentiels de départ sont absents
if (empty($type_activite) || empty($nom_groupe) || empty($nom_activite)) {
    header("Location: declare_activity.php");
    exit();
}
// Récupération des informations sur le type et la catégorie dans le Catalogue
// TODO: Use getCatalogueEntry($bdd, getCategorieByType($bdd, $type_activite), $type_activite)
$stmtCat = prepareAndExecute($bdd, "SELECT cata.idcatalogue, cat.nom FROM catalogue cata JOIN categorie cat USING (idcategorie) JOIN Type t USING(idType) WHERE t.nom = ?", [$type_activite]);
$catalogueInfo = $stmtCat->fetch(PDO::FETCH_ASSOC);

if (!$catalogueInfo) {
    header("Location: declare_activity.php");
    exit();
}

$idCatalogue = (int)$catalogueInfo['idcatalogue'];
$categorie = $catalogueInfo['categorie']; // TODO: use getCategoryById($bdd, $catalogueInfo['idcategorie'])

// Liste des rôles de participation ('idattribut', 'nom')
$stmtRoles = $bdd->query("SELECT idattribut, nom FROM attribut WHERE typeattribut = 'participation' ORDER BY nom");
$roles_participation = $stmtRoles->fetchAll(PDO::FETCH_ASSOC);

$activite_declaree = null;
$role_nom_declare = "Non renseigné";

// Traitement de l'envoi du formulaire détaillé
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["valider_activite"])) {
    // Vérification des activités en double.
    $checkDuplicate = prepareAndExecute(
            $bdd, // TODO: Corriger avec le nouveu système de typage.
            "SELECT a.idactivite FROM activite a
         JOIN activiteutilisateur au ON a.idactivite = au.idactivite
         JOIN rattachement rat ON au.utilisateur = rat.utilisateur
         JOIN structure str ON rat.structure = str.idstructure
         WHERE a.nomactivite = ? AND str.nom = ? AND a.type = ?",
            [$nom_activite, $nom_groupe, $idCatalogue]
    );

    if ($checkDuplicate->fetch()) {
        $pageState = $state_duplicateIssue;
    } else {
        // Récupération des champs du formulaire (noms en minuscules)
        $date_debut = !empty($_POST["date_debut"]) ? $_POST["date_debut"] : null;
        $date_fin   = !empty($_POST["date_fin"]) ? $_POST["date_fin"] : null;
        $role_part  = !empty($_POST["role_participation"]) ? $_POST["role_participation"] : null;

        $tauxencadrement        = (isset($_POST["tauxencadrement"]) && $_POST["tauxencadrement"] !== "") ? (int)$_POST["tauxencadrement"] : null;
        $nomcodirecteur         = !empty($_POST["nomcodirecteur"]) ? trim($_POST["nomcodirecteur"]) : null;
        $tauxcodirecteur        = (isset($_POST["tauxcodirecteur"]) && $_POST["tauxcodirecteur"] !== "") ? (int)$_POST["tauxcodirecteur"] : null;
        $modefinancement        = !empty($_POST["modefinancement"]) ? trim($_POST["modefinancement"]) : null;
        $productionscientifique = !empty($_POST["productionscientifique"]) ? trim($_POST["productionscientifique"]) : null;

        // Ajout d'activité dans la table activité.
        $insertStmt = prepareAndExecute(
                $bdd, // TODO: Corriger avec le nouveu système de typage.
                "INSERT INTO activite (type, nomactivite, date_debut, date_fin, tauxencadrement, nomcodirecteur, tauxcodirecteur, productionscientifique, modefinancement)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING *",
                [
                        $idCatalogue,
                        $nom_activite,
                        $date_debut,
                        $date_fin,
                        $tauxencadrement,
                        $nomcodirecteur,
                        $tauxcodirecteur,
                        $productionscientifique,
                        $modefinancement
                ]
        );

        $activite_declaree = $insertStmt->fetch(PDO::FETCH_ASSOC);

        if ($activite_declaree) {
            // Association de l'utilisateur avec son rôle.
            prepareAndExecute(
                    $bdd,
                    "INSERT INTO activiteutilisateur (idactivite, utilisateur, idattribut, typeattribut)
                 VALUES (?, ?, ?, 'participation')",
                    [$activite_declaree['idactivite'], $username, $role_part]
            );

            // Récupération du libellé du rôle pour l'affichage récapitulatif
            if ($role_part) {
                // Liste des noms des rôles de participation.
                $roleLabelStmt = prepareAndExecute($bdd, "SELECT nom FROM attribut WHERE idattribut = ? AND typeattribut = 'participation'", [$role_part]);
                $roleRow = $roleLabelStmt->fetch(PDO::FETCH_ASSOC);
                if ($roleRow) {
                    $role_nom_declare = $roleRow['nom'];
                }
            }

            $pageState = $state_success;
        } else {
            $pageState = $state_EmptyInputFormat;
        }
    }
}
//TODO: Rendre la date de fin pas obligatoire à renseigner
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <title>Déclarer une activité</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
    <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
</head>

<body class="bg-color-wh d-flex flex-1 flex-column">
<?php include "../utils/main_header.html"; ?>

<h1 class="txt-center">Déclarer une activité</h1>

<section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
    <div class="horizontal-placeholder"></div>
    <div class="vertical-placeholder"></div>

    <nav id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
        <h2 class="txt-center">Navigation</h2>

        <a class='link-1 txt-color-bk' href='declare_activity.php'>Nouvelle déclaration</a>
        <a class='link-1 txt-color-bk' href='modify_activity.php'>Modifier une activité</a>

        <h2 class="txt-center">Informations</h2>

        <?php
        if ($pageState == $state_EmptyInputFormat) {
            echo "<p>Champ invalide</p>";
        } elseif ($pageState == $state_duplicateIssue) {
            echo "<p>Activité déjà déclarée</p>";
        } elseif ($pageState == $state_success) {
            echo "<p>Activité déclarée !</p>";
        }
        ?>
    </nav>

    <div class="vertical-placeholder"></div>

    <section class="bg-color-wh d-flex flex-center flex-column display">
        <article class="bg-color-lg d-flex flex-center flex-column sub-display">
            <h2>
                <?= ($pageState == $state_success) ? "Récapitulatif de l'activité déclarée" : "Compléter les informations : " . htmlspecialchars($type_activite) ?>
            </h2>

            <div>
                <?php if ($pageState == $state_success && $activite_declaree): ?>
                    <!-- Affichage de toutes les données de l'activité enregistrée -->
                    <div>
                        <p><strong>Nom de l'activité :</strong> <?= htmlspecialchars($activite_declaree['nomactivite']) ?></p>
                        <p><strong>Groupe de rattachement :</strong> <?= htmlspecialchars($nom_groupe) ?></p>
                        <p><strong>Type d'activité :</strong> <?= htmlspecialchars($type_activite) ?></p>
                        <p><strong>Catégorie :</strong> <?= htmlspecialchars($categorie) ?></p>
                        <p><strong>Déclarant :</strong> <?= htmlspecialchars($username) ?></p>
                        <p><strong>Rôle du déclarant :</strong> <?= htmlspecialchars($role_nom_declare) ?></p>
                        <p><strong>Date de début :</strong> <?= htmlspecialchars($activite_declaree['date_debut'] ?? 'Non spécifiée') ?></p>
                        <p><strong>Date de fin :</strong> <?= htmlspecialchars($activite_declaree['date_fin'] ?? 'Non spécifiée') ?></p>

                        <?php if (!is_null($activite_declaree['tauxencadrement'])): ?>
                            <p><strong>Taux d'encadrement :</strong> <?= htmlspecialchars($activite_declaree['tauxencadrement']) ?>%</p>
                        <?php endif; ?>

                        <?php if (!empty($activite_declaree['nomcodirecteur'])): ?>
                            <p><strong>Co-directeur :</strong> <?= htmlspecialchars($activite_declaree['nomcodirecteur']) ?></p>
                            <p><strong>Taux du co-directeur :</strong> <?= htmlspecialchars($activite_declaree['tauxcodirecteur'] ?? '0') ?>%</p>
                        <?php endif; ?>

                        <?php if (!empty($activite_declaree['modefinancement'])): ?>
                            <p><strong>Financement / Source / Organisme :</strong> <?= htmlspecialchars($activite_declaree['modefinancement']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($activite_declaree['productionscientifique'])): ?>
                            <p><strong>Production scientifique / Description :</strong><br><?= nl2br(htmlspecialchars($activite_declaree['productionscientifique'])) ?></p>
                        <?php endif; ?>
                    </div>

                    <br>
                    <div>
                        <a class="link-1 txt-color-bk" href="declare_activity.php">Déclarer une autre activité</a>
                    </div>

                <?php else: ?>
                    <!-- Formulaire adapté selon le type d'activité -->
                    <form action="form_declare_activity.php" method="post">
                        <input type="hidden" name="type_activite" value="<?= htmlspecialchars($type_activite) ?>">
                        <input type="hidden" name="nom_groupe" value="<?= htmlspecialchars($nom_groupe) ?>">
                        <input type="hidden" name="nom_activite" value="<?= htmlspecialchars($nom_activite) ?>">

                        <div>
                            <label>
                                Groupe :
                                <input type="text" value="<?= htmlspecialchars($nom_groupe) ?>" disabled>
                            </label>
                        </div>

                        <div>
                            <label>
                                Activité :
                                <input type="text" value="<?= htmlspecialchars($nom_activite) ?>" disabled>
                            </label>
                        </div>

                        <div>
                            <label>
                                Votre rôle dans l'activité :
                                <select name="role_participation">
                                    <option value="">-- Choisir un rôle --</option>
                                    <?php foreach ($roles_participation as $role): ?>
                                        <option value="<?= htmlspecialchars($role['idattribut']) ?>" <?= (isset($_POST['role_participation']) && $_POST['role_participation'] === $role['idattribut']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($role['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </div>

                        <?php
                        // 1. Encadrement doctoral et Thèses soutenues
                        if ($categorie === 'Encadrement doctoral' || str_contains($type_activite, 'Thèse')): ?>
                            <div>
                                <label>Date de début :
                                    <input type="date" name="date_debut" value="<?= htmlspecialchars($_POST['date_debut'] ?? '') ?>" required>
                                </label>
                            </div>
                            <div>
                                <label>Date de soutenance (ou fin) :
                                    <input type="date" name="date_fin" value="<?= htmlspecialchars($_POST['date_fin'] ?? '') ?>">
                                </label>
                            </div>
                            <div>
                                <label>Taux d'encadrement (%) :
                                    <input type="number" name="tauxencadrement" min="0" max="100" value="<?= htmlspecialchars($_POST['tauxencadrement'] ?? '') ?>" placeholder="ex. 50">
                                </label>
                            </div>
                            <div>
                                <label>Nom du co-directeur :
                                    <input type="text" name="nomcodirecteur" value="<?= htmlspecialchars($_POST['nomcodirecteur'] ?? '') ?>" placeholder="ex. Paul Leroy">
                                </label>
                            </div>
                            <div>
                                <label>Taux du co-directeur (%) :
                                    <input type="number" name="tauxcodirecteur" min="0" max="100" value="<?= htmlspecialchars($_POST['tauxcodirecteur'] ?? '') ?>" placeholder="ex. 50">
                                </label>
                            </div>
                            <div>
                                <label>Mode de financement :
                                    <input type="text" name="modefinancement" value="<?= htmlspecialchars($_POST['modefinancement'] ?? '') ?>" placeholder="ex. Contrat doctoral">
                                </label>
                            </div>
                            <div>
                                <label>Production scientifique associée :
                                    <textarea name="productionscientifique" rows="3" placeholder="Articles, revues, conférences en lien avec la thèse..."><?= htmlspecialchars($_POST['productionscientifique'] ?? '') ?></textarea>
                                </label>
                            </div>

                        <?php
                        // 2. Projets et Contrats de recherche
                        elseif ($categorie === 'Contrats et financements' || $type_activite === 'Projet de recherche'): ?>
                            <div>
                                <label>Date de début :
                                    <input type="date" name="date_debut" value="<?= htmlspecialchars($_POST['date_debut'] ?? '') ?>" required>
                                </label>
                            </div>
                            <div>
                                <label>Date de fin :
                                    <input type="date" name="date_fin" value="<?= htmlspecialchars($_POST['date_fin'] ?? '') ?>" required>
                                </label>
                            </div>
                            <div>
                                <label>Source de financement :
                                    <input type="text" name="modefinancement" value="<?= htmlspecialchars($_POST['modefinancement'] ?? '') ?>" placeholder="ex. ANR, Région Hauts-de-France">
                                </label>
                            </div>
                            <div>
                                <label>Partenaires et objectifs du projet :
                                    <textarea name="productionscientifique" rows="3" placeholder="Partenaires académiques/industriels, livrables..."><?= htmlspecialchars($_POST['productionscientifique'] ?? '') ?></textarea>
                                </label>
                            </div>

                        <?php
                        // 3. Publications
                        elseif ($categorie === 'Publications'): ?>
                            <div>
                                <label>Date de publication / conférence :
                                    <input type="date" name="date_debut" value="<?= htmlspecialchars($_POST['date_debut'] ?? '') ?>" required>
                                </label>
                            </div>
                            <div>
                                <label>Nom du journal / conférence / éditeur :
                                    <input type="text" name="modefinancement" value="<?= htmlspecialchars($_POST['modefinancement'] ?? '') ?>" placeholder="ex. International Journal of Computer Science">
                                </label>
                            </div>
                            <div>
                                <label>Références bibliographiques (DOI, volume, pages) :
                                    <textarea name="productionscientifique" rows="3" placeholder="DOI, volume, pagination, résumé..."><?= htmlspecialchars($_POST['productionscientifique'] ?? '') ?></textarea>
                                </label>
                            </div>

                        <?php
                        // 4. Rayonnement et Responsabilités
                        elseif ($categorie === 'Rayonnement' || $categorie === 'Responsabilités'): ?>
                            <div>
                                <label>Date de début :
                                    <input type="date" name="date_debut" value="<?= htmlspecialchars($_POST['date_debut'] ?? '') ?>" required>
                                </label>
                            </div>
                            <div>
                                <label>Date de fin (facultatif si mandat en cours) :
                                    <input type="date" name="date_fin" value="<?= htmlspecialchars($_POST['date_fin'] ?? '') ?>">
                                </label>
                            </div>
                            <div>
                                <label>Organisme / Université / Instance :
                                    <input type="text" name="modefinancement" value="<?= htmlspecialchars($_POST['modefinancement'] ?? '') ?>" placeholder="ex. CNU 27e section, Université invitante">
                                </label>
                            </div>
                            <div>
                                <label>Description du mandat ou de la mission :
                                    <textarea name="productionscientifique" rows="3" placeholder="Précisions sur la mission, rôle particulier..."><?= htmlspecialchars($_POST['productionscientifique'] ?? '') ?></textarea>
                                </label>
                            </div>

                        <?php
                        // 5. Autres types par défaut (Logiciel, Jeu de données, Brevet, etc.)
                        else: ?>
                            <div>
                                <label>Date de début :
                                    <input type="date" name="date_debut" value="<?= htmlspecialchars($_POST['date_debut'] ?? '') ?>">
                                </label>
                            </div>
                            <div>
                                <label>Date de fin :
                                    <input type="date" name="date_fin" value="<?= htmlspecialchars($_POST['date_fin'] ?? '') ?>">
                                </label>
                            </div>
                            <div>
                                <label>Description / Informations complémentaires :
                                    <textarea name="productionscientifique" rows="3" placeholder="Dépôt APP, lien GitHub, organisme de dépôt..."><?= htmlspecialchars($_POST['productionscientifique'] ?? '') ?></textarea>
                                </label>
                            </div>
                        <?php endif; ?>

                        <button type="submit" name="valider_activite" value="1">Enregistrer l'activité</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="horizontal-placeholder"></div>
        </article>
    </section>

    <div class="vertical-placeholder"></div>
</section>

<?php include "../utils/main_footer.html"; ?>
</body>
</html>