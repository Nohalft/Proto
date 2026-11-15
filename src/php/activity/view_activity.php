<?php
session_start();
require "../utils/bdd_connect.php";
require "../utils/user_utils.php";
require "../utils/state_utils.php";
/** @var $bdd PDO */

// 1. Récupération de l'identifiant de l'activité (soit par GET, soit depuis la session)
$id_activite = null;
if (isset($_GET["id"]) && is_numeric($_GET["id"])) {
    $id_activite = (int)$_GET["id"];
} elseif (isset($_SESSION["last_activity_id"])) {
    $id_activite = (int)$_SESSION["last_activity_id"];
}

if ($id_activite === null) {
    header("Location: declare_activity.php");
    exit();
}

// 2. Récupération des informations principales de l'activité et de sa catégorie dans le catalogue
$activite = prepareAndExecute($bdd,
    "SELECT a.idactivite, a.nomactivite, a.date_debut, a.date_fin, c.nomtype, c.categorie 
     FROM activite a
     JOIN catalogue c ON a.type = c.idcatalogue
     WHERE a.idactivite = ?",
    [$id_activite]
)->fetch(PDO::FETCH_ASSOC);

if (!$activite) {
    die("Activité introuvable.");
}

// 3. Récupération des membres associés à cette activité et de leur rôle
$membres = prepareAndExecute($bdd,
    "SELECT fp.nom, fp.prenom, fp.utilisateur, att.nom AS role_nom
     FROM activiteutilisateur au
     JOIN fichepersonnel fp ON fp.utilisateur = au.utilisateur
     LEFT JOIN attribut att ON att.idattribut = au.idattribut AND att.typeattribut = 'participation'
     WHERE au.idactivite = ?
     ORDER BY fp.nom ASC, fp.prenom ASC",
    [$id_activite]
)->fetchAll(PDO::FETCH_ASSOC);

// 4. Récupération des valeurs spécifiques saisies pour les champs du formulaire (texte ou liste de valeurs)
$champs_specifiques = prepareAndExecute($bdd,
    "SELECT ct.nomchamp, COALESCE(vc.valeurtexte, vl.libelle) AS valeur
     FROM valeurchamp vc
     JOIN champtype ct ON ct.idchamp = vc.idchamp
     LEFT JOIN valeurliste vl ON vl.idvaleur = vc.idvaleur
     WHERE vc.idactivite = ?
     ORDER BY ct.ordre ASC",
    [$id_activite]
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Détails de l'activité</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/main.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/class.css">
        <link rel="stylesheet" type="text/css" href="../../css/main_style/id.css">
    </head>

    <body class="bg-color-wh d-flex flex-1 flex-column">
        <?php include "../utils/main_header.html"; ?>

        <h1 class="txt-center">Activité déclarée</h1>

        <section id="main" class="bg-color-wh d-flex flex-1 flex-center flex-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="bg-color-lg d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>
                <a class='link-1 txt-color-bk' href='declare_activity.php'>Déclarer une activité</a>
                <a class='link-1 txt-color-bk' href='modify_activity.php'>Modifier une activité</a>

                <h2 class="txt-center">Informations</h2>
                <p><strong>Statut :</strong> Déclarée</p>
                <p><strong>Catégorie :</strong> <?= htmlspecialchars($activite["categorie"]) ?></p>
                <p><strong>Type :</strong> <?= htmlspecialchars($activite["nomtype"]) ?></p>
            </nav>

            <div class="vertical-placeholder"></div>

            <section class="bg-color-wh d-flex flex-center flex-column display">
                <article class="bg-color-lg d-flex flex-left flex-column sub-display">
                    <h2><?= htmlspecialchars($activite["nomactivite"]) ?></h2>

                    <div>
                        <h3>Période</h3>
                        <p>
                            <strong>Date de début :</strong>
                            <?= !empty($activite["date_debut"]) ? htmlspecialchars($activite["date_debut"]) : "Non renseignée" ?>
                        </p>
                        <p>
                            <strong>Date de fin :</strong>
                            <?= !empty($activite["date_fin"]) ? htmlspecialchars($activite["date_fin"]) : "En cours / Non renseignée" ?>
                        </p>
                    </div>

                    <div>
                        <h3>Membres et participants</h3>
                        <?php if (empty($membres)): ?>
                            <p>Aucun membre associé.</p>
                        <?php else: ?>
                            <ul>
                                <?php foreach ($membres as $membre): ?>
                                    <li>
                                        <?= htmlspecialchars($membre["prenom"] . " " . $membre["nom"]) ?>
                                        (<em><?= htmlspecialchars($membre["utilisateur"]) ?></em>)
                                        <?php if (!empty($membre["role_nom"])): ?>
                                            — <strong><?= htmlspecialchars($membre["role_nom"]) ?></strong>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <div>
                        <h3>Détails spécifiques</h3>
                        <?php if (empty($champs_specifiques)): ?>
                            <p>Aucun détail supplémentaire enregistré.</p>
                        <?php else: ?>
                            <ul>
                                <?php foreach ($champs_specifiques as $champ): ?>
                                    <li>
                                        <strong><?= htmlspecialchars($champ["nomchamp"]) ?> :</strong>
                                        <?= nl2br(htmlspecialchars($champ["valeur"] ?? '')) ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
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
