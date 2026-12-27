<?php
// ==================================================================================
// Create an activities report on a specified period.
// ==================================================================================

// Relative path to the PHP file, used as a reference within the website pages.
$_PHP = "../";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["__auth__"] = $_PHP;
require_once $_PHP . "auth/check.php";
require_once $_PHP . "utils/user_utils.php";
require_once $_PHP . "utils/activity_utils.php";
require_once $_PHP . "utils/personal_profile_utils.php";
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue
$page_state    = $state_default;

// Advanced page state
$state_EmptyInputFormat= -1;    // Nothing was sent by the form
$state_InvalidPeriod   = -2;    // La date de début est après la date de fin
$state_noActivity      = -3;    // Aucune activité sur la période
$state_pdfError        = -4;    // Le PDF n'a pas pu être créé sur le serveur

// Rough data used to define information used in the file.
$username = $_SESSION["username"];

// Placeholders
$periode_debut= "";
$periode_fin  = "";
$fiche        = null;
$statut_courant   = "Non renseigné";
$liste_structures = [];
$liste_activites  = [];
$nb_par_categorie = [];

// ---------------------------------------------------------------------
// 1. Traitement du formulaire (choix de la période ou téléchargement du rapport)
// ---------------------------------------------------------------------
if (isset($_SERVER["REQUEST_METHOD"]) && $_SERVER["REQUEST_METHOD"] == "POST" && (isset($_POST["generer_rapport"]) || isset($_POST["telecharger"]))) {
    $periode_debut = trim($_POST["periode_debut"] ?? "");
    $periode_fin   = trim($_POST["periode_fin"] ?? "");

    if ($periode_debut == "" || $periode_fin == "") {
        $page_state = $state_EmptyInputFormat;
    } elseif ($periode_debut > $periode_fin) {
        // Les dates sont au format AAAA-MM-JJ : on peut les comparer comme du texte
        $page_state = $state_InvalidPeriod;
    } else {
        // Liste des activités de l'utilisateur ayant eu lieu (même partiellement) sur la période.
        $liste_activites = getUserActivitiesOnPeriod($bdd, $username, $periode_debut, $periode_fin);

        if (count($liste_activites) == 0) {
            // Aucune activité, on ne génère pas de rapport
            $page_state = $state_noActivity;
        } else {
            // On récupère les informations de l'en-tête du rapport

            // L’identité de l’utilisateur.
            $fiche = getUserProfile($bdd, $username);

            // Le Statut de l’utilisateur.
            $statut = getUserStatusName($bdd, $username);
            if ($statut) {
                $statut_courant = $statut;
            }

            // Liste des rattachements de l’utilisateur sur la période (d'après l'historique).
            $liste_structures = getUserAffiliationsNameOnPeriod($bdd, $username, $periode_debut, $periode_fin);

            // Nombre d'activités par catégorie (pour la synthèse)
            foreach ($liste_activites as $act) {
                if (!isset($nb_par_categorie[$act["categorie"]])) {
                    $nb_par_categorie[$act["categorie"]] = 0;
                }
                $nb_par_categorie[$act["categorie"]] = $nb_par_categorie[$act["categorie"]] + 1;
            }

            $page_state = $state_success;
        }
    }
}

// ---------------------------------------------------------------------
// 2. Téléchargement du rapport en LaTeX (.tex) ou en PDF
//    Le fichier est envoyé AVANT le HTML de la page, puis on s'arrête (exit).
// ---------------------------------------------------------------------
if ($page_state == $state_success && isset($_POST["telecharger"])) {
    // Construction du document LaTeX (le même texte sert pour le .tex et pour le PDF)
    // Les chaînes sont entre apostrophes : PHP ne transforme pas les \ du LaTeX.
    $tex = '\documentclass[11pt,a4paper]{article}' . "\n";
    $tex = $tex . '\usepackage[utf8]{inputenc}' . "\n";
    $tex = $tex . '\usepackage[T1]{fontenc}' . "\n";
    $tex = $tex . '\IfFileExists{french.ldf}{\usepackage[french]{babel}}{}' . "\n";
    $tex = $tex . '\usepackage{lmodern}' . "\n";
    $tex = $tex . '\usepackage[margin=2cm]{geometry}' . "\n";
    $tex = $tex . '\usepackage{array}' . "\n";
    $tex = $tex . '\usepackage{booktabs}' . "\n";
    $tex = $tex . '\usepackage{longtable}' . "\n";
    $tex = $tex . '\usepackage{lastpage}' . "\n";
    $tex = $tex . '\usepackage{fancyhdr}' . "\n";
    $tex = $tex . '\pagestyle{fancy}' . "\n";
    $tex = $tex . '\fancyhf{}' . "\n";
    $tex = $tex . '\lhead{Rapport d\'activités -- ' . latexEscape($fiche["prenom"] . " " . $fiche["nom"]) . '}' . "\n";
    $tex = $tex . '\rhead{Du ' . displayDate($periode_debut) . ' au ' . displayDate($periode_fin) . '}' . "\n";
    $tex = $tex . '\cfoot{Page \thepage\ / \pageref{LastPage}}' . "\n";
    $tex = $tex . '\setlength{\parindent}{0pt}' . "\n";
    // Colonne de largeur fixe, texte aligné à gauche
    $tex = $tex . '\newcolumntype{P}[1]{>{\raggedright\arraybackslash\hspace{0pt}}p{#1}}' . "\n";
    $tex = $tex . '\begin{document}' . "\n";

    // Titre
    $tex = $tex . '\begin{center}' . "\n";
    $tex = $tex . '{\LARGE\bfseries Rapport d\'activités individuel}\\\\[0.4cm]' . "\n";
    $tex = $tex . '{\large Période du ' . displayDate($periode_debut) . ' au ' . displayDate($periode_fin) . '}' . "\n";
    $tex = $tex . '\end{center}' . "\n";

    // En-tête du rapport
    $tex = $tex . '\section*{Informations}' . "\n";
    $tex = $tex . '\begin{tabular}{@{}>{\bfseries}l P{10cm}@{}}' . "\n";
    $tex = $tex . 'Nom & ' . latexEscape($fiche["prenom"] . " " . $fiche["nom"]) . ' \\\\' . "\n";
    $tex = $tex . 'Email & ' . latexEscape($fiche["email_pro"]) . ' \\\\' . "\n";
    $tex = $tex . 'Statut actuel & ' . latexEscape($statut_courant) . ' \\\\' . "\n";
    $tex = $tex . 'Structure(s) de rattachement & ' . (count($liste_structures) == 0 ? "Aucune" : latexEscape(implode(", ", $liste_structures))) . ' \\\\' . "\n";
    $tex = $tex . 'Rapport généré le & ' . date("d/m/Y") . ' \\\\' . "\n";
    $tex = $tex . '\end{tabular}' . "\n";

    // Synthèse : nombre d'activités par catégorie
    $tex = $tex . '\section*{Synthèse}' . "\n";
    $tex = $tex . '\begin{tabular}{l r}' . "\n";
    $tex = $tex . '\toprule' . "\n";
    $tex = $tex . '\textbf{Catégorie} & \textbf{Nombre d\'activités} \\\\' . "\n";
    $tex = $tex . '\midrule' . "\n";
    foreach ($nb_par_categorie as $nom_categorie => $nombre) {
        $tex = $tex . latexEscape($nom_categorie) . ' & ' . $nombre . ' \\\\' . "\n";
    }
    $tex = $tex . '\midrule' . "\n";
    $tex = $tex . '\textbf{Total} & \textbf{' . count($liste_activites) . '} \\\\' . "\n";
    $tex = $tex . '\bottomrule' . "\n";
    $tex = $tex . '\end{tabular}' . "\n";

    // Détail : un tableau par catégorie (longtable continue sur la page suivante si besoin)
    $tex = $tex . '\section*{Détail des activités}' . "\n";
    $tex = $tex . '\setlength{\tabcolsep}{4pt}' . "\n";
    $entete = '\toprule' . "\n"
            . '\textbf{Activité} & \textbf{Type} & \textbf{Début} & \textbf{Fin} & \textbf{Mon rôle} & \textbf{Précisions} \\\\' . "\n"
            . '\midrule' . "\n";

    $categorie_courante = "";
    foreach ($liste_activites as $act) {
        // On ouvre un nouveau tableau à chaque changement de catégorie
        if ($act["categorie"] != $categorie_courante) {
            if ($categorie_courante != "") {
                $tex = $tex . '\bottomrule' . "\n" . '\end{longtable}}' . "\n";
            }
            $categorie_courante = $act["categorie"];
            $tex = $tex . "\n" . '{\small' . "\n";
            $tex = $tex . '\begin{longtable}{P{2.9cm} P{2.1cm} P{1.9cm} P{1.9cm} P{2.2cm} P{3.9cm}}' . "\n";
            // Le nom de la catégorie est la 1re ligne du tableau : il ne reste pas seul en bas de page
            $tex = $tex . '\multicolumn{6}{@{}l}{\normalsize\bfseries ' . latexEscape($categorie_courante) . '} \\\\[4pt]' . "\n";
            $tex = $tex . $entete . '\endfirsthead' . "\n";
            $tex = $tex . $entete . '\endhead' . "\n";
        }

        // Colonne "Précisions" : même contenu que dans la page
        $precisions = [];
        if (!is_null($act["tauxencadrement"])) {
            $precisions[] = 'Encadrement : ' . latexEscape($act["tauxencadrement"]) . '\,\%';
        }
        if (!empty($act["nomcodirecteur"])) {
            $precisions[] = 'Co-directeur : ' . latexEscape($act["nomcodirecteur"]) . ' (' . latexEscape($act["tauxcodirecteur"] ?? "0") . '\,\%)';
        }
        if (!empty($act["modefinancement"])) {
            $precisions[] = latexEscape($act["modefinancement"]);
        }
        if (!empty($act["productionscientifique"])) {
            $precisions[] = latexEscape($act["productionscientifique"]);
        }

        $tex = $tex . latexEscape($act["nomactivite"]) . ' & '
                . latexEscape($act["nomtype"]) . ' & '
                . displayDate($act["date_debut"]) . ' & '
                . displayDate($act["date_fin"]) . ' & '
                . latexEscape($act["role"] ?? "Non renseigné") . ' & '
                . (count($precisions) == 0 ? "--" : implode(' \newline ', $precisions)) . ' \\\\' . "\n";
    }
    if ($categorie_courante != "") {
        $tex = $tex . '\bottomrule' . "\n" . '\end{longtable}}' . "\n";
    }

    $tex = $tex . '\end{document}' . "\n";

    $nom_fichier = "rapport_activites_" . $periode_debut . "_" . $periode_fin;

    if ($_POST["telecharger"] == "tex") {
        // Envoi du fichier .tex
        header("Content-Type: application/x-tex; charset=UTF-8");
        header('Content-Disposition: attachment; filename="' . $nom_fichier . '.tex"');
        echo $tex;
        exit();
    }

    if ($_POST["telecharger"] == "pdf") {
        $pdf = null;

        // Dossier temporaire unique : les rapports de deux utilisateurs ne se mélangent pas
        $dossier = sys_get_temp_dir() . "/rapport_" . bin2hex(random_bytes(8));

        if (function_exists("exec") && mkdir($dossier, 0700)) {
            file_put_contents($dossier . "/rapport.tex", $tex);

            // Compilation avec pdflatex, deux fois : la 2e donne le nombre total de pages ("Page 1 / 2")
            $commande = "pdflatex -interaction=nonstopmode -halt-on-error -output-directory="
                    . escapeshellarg($dossier) . " " . escapeshellarg($dossier . "/rapport.tex") . " 2>&1";
            $sortie = [];
            $code_retour = 1;
            exec($commande, $sortie, $code_retour);
            if ($code_retour == 0) {
                exec($commande, $sortie, $code_retour);
            }

            if ($code_retour == 0 && file_exists($dossier . "/rapport.pdf")) {
                $pdf = file_get_contents($dossier . "/rapport.pdf");
            }

            // Suppression des fichiers temporaires (.tex, .aux, .log, .pdf)
            foreach (glob($dossier . "/*") as $fichier) {
                unlink($fichier);
            }
            rmdir($dossier);
        }

        if ($pdf !== null) {
            // Envoi du fichier .pdf
            header("Content-Type: application/pdf");
            header('Content-Disposition: attachment; filename="' . $nom_fichier . '.pdf"');
            echo $pdf;
            exit();
        }

        // pdflatex absent ou erreur : on réaffiche la page avec un message
        $page_state = $state_pdfError;
    }
}

// Petite fonction pour afficher une date au format jj/mm/aaaa
function displayDate($date): string
{
    if ($date == null) {
        return "Non spécifiée";
    }
    return date("d/m/Y", strtotime($date));
}

// Petite fonction pour protéger un texte avant de le mettre dans le LaTeX
// (les caractères \ & % $ # _ { } ~ ^ ont un sens spécial et feraient planter la compilation)
function latexEscape($texte): string
{
    $remplacements = [
            "\\" => '\textbackslash{}',
            "&"  => '\&',
            "%"  => '\%',
            "$"  => '\$',
            "#"  => '\#',
            "_"  => '\_',
            "{"  => '\{',
            "}"  => '\}',
            "~"  => '\textasciitilde{}',
            "^"  => '\textasciicircum{}',
            "\n" => ' \newline '
    ];
    return strtr(str_replace("\r", "", (string)$texte), $remplacements);
}
// ==================================================================================
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <title>Rapport d'activités</title>
        <?php include $_PHP . "utils/shortcut/meta.php"; ?>
    </head>

    <body class="flex-main-column">
        <?php include $_PHP . "utils/shortcut/header.php"; ?>
        
        <h1 class="txt-center">Rapport d'activités</h1>

        <section id="main" class="flex-main-row">
            <div class="horizontal-placeholder"></div>
            <div class="vertical-placeholder"></div>

            <nav id="side-menu" class="d-flex flex-left flex-column">
                <h2 class="txt-center">Navigation</h2>
        
                <a class="link-1" href="declare_activity.php">Déclarer une activité</a>
                <a class="link-1" href="research_activity.php">Chercher une activité</a>
        
                <h2 class="txt-center">Informations</h2>
        
                <?php
                if ($page_state == $state_EmptyInputFormat) {
                    echo "<p>Veuillez renseigner la date de début et la date de fin de la période.</p>";
                } elseif ($page_state == $state_InvalidPeriod) {
                    echo "<p>La date de début doit être avant la date de fin.</p>";
                } elseif ($page_state == $state_noActivity) {
                    echo "<p>Aucune activité sur cette période : impossible de générer un rapport.</p>";
                } elseif ($page_state == $state_success) {
                    echo "<p>Rapport généré !</p>";
                } elseif ($page_state == $state_pdfError) {
                    echo "<p>Le PDF n'a pas pu être créé sur le serveur. Téléchargez la version LaTeX (.tex).</p>";
                }
                ?>
            </nav>
        
            <div class="vertical-placeholder"></div>

            <section id="display" class="flex-main-column">
        
                <!-- ===================== Choix de la période ===================== -->
                <article class="bg-color-lg flex-main-column sub-display">
                    <h2>Choisir la période</h2>
        
                    <form action="report_activity.php" method="post">
                        <div>
                            <label>Du :
                                <input type="date" name="periode_debut" value="<?= htmlspecialchars($periode_debut) ?>" required>
                            </label>
                            
                            <label>au :
                                <input type="date" name="periode_fin" value="<?= htmlspecialchars($periode_fin) ?>" required>
                            </label>
                        </div>

                        <div class="d-flex">
                            <div class="vertical-placeholder"></div>

                            <button class="link-2" type="submit" name="generer_rapport" value="1">Générer le rapport</button>

                            <div class="vertical-placeholder"></div>
                        </div>
                    </form>
        
                    <?php if ($page_state == $state_noActivity): ?>
                        <!-- CA 2 : aucune activité sur la période -->
                        <p>Le système ne peut pas générer de rapport : vous n'avez aucune activité déclarée
                            entre le <?= displayDate($periode_debut) ?> et le <?= displayDate($periode_fin) ?>.</p>
                    <?php endif; ?>
        
                    <div class="horizontal-placeholder"></div>
                </article>
        
                <!-- ===================== Rapport (CA 1) ===================== -->
                <?php if ($page_state == $state_success || $page_state == $state_pdfError): ?>
                    <article class="bg-color-lg flex-main-column sub-display">
                        <h2>Rapport d'activités individuel</h2>
        
                        <!-- En-tête du rapport -->
                        <div>
                            <p><strong>Nom :</strong> <?= htmlspecialchars($fiche["prenom"] . " " . $fiche["nom"]) ?></p>
                            <p><strong>Email :</strong> <?= htmlspecialchars($fiche["email_pro"]) ?></p>
                            <p><strong>Statut actuel :</strong> <?= htmlspecialchars($statut_courant) ?></p>
                            <p><strong>Structure(s) de rattachement :</strong>
                                <?= count($liste_structures) == 0 ? "Aucune" : htmlspecialchars(implode(", ", $liste_structures)) ?>
                            </p>
                            <p><strong>Période :</strong> du <?= displayDate($periode_debut) ?> au <?= displayDate($periode_fin) ?></p>
                            <p><strong>Rapport généré le :</strong> <?= date("d/m/Y") ?></p>
                        </div>
        
                        <!-- Synthèse : nombre d'activités par catégorie -->
                        <h2>Synthèse</h2>
                        <table>
                            <thead>
                                <tr>
                                    <th class="bg-color-mg">Catégorie</th>
                                    <th class="bg-color-mg">Nombre d'activités</th>
                                </tr>
                            </thead>
        
                            <tbody>
                                <?php foreach ($nb_par_categorie as $nom_categorie => $nombre): ?>
                                    <tr>
                                        <td class="bg-color-wh"><?= htmlspecialchars($nom_categorie) ?></td>
                                        <td class="bg-color-wh"><?= $nombre ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr>
                                    <td class="bg-color-wh"><strong>Total</strong></td>
                                    <td class="bg-color-wh"><strong><?= count($liste_activites) ?></strong></td>
                                </tr>
                            </tbody>
                        </table>
        
                        <!-- Détail : un tableau par catégorie -->
                        <h2>Détail des activités</h2>
        
                        <?php
                        $categorie_courante = "";
                        foreach ($liste_activites as $act) {
                            // On ouvre un nouveau tableau à chaque changement de catégorie
                            if ($act["categorie"] != $categorie_courante) {
                                $categorie_courante = $act["categorie"];
                                echo "<h3>$categorie_courante</h3>";
                            }
                            ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th class="bg-color-mg">Activité</th>
                                        <th class="bg-color-mg">Type</th>
                                        <th class="bg-color-mg">Début</th>
                                        <th class="bg-color-mg">Fin</th>
                                        <th class="bg-color-mg">Mon rôle</th>
                                        <th class="bg-color-mg">Précisions</th>
                                    </tr>
                                </thead>
        
                                <tbody>
                                    <tr>
                                        <td class="bg-color-wh"><?= htmlspecialchars($act["nomactivite"]) ?></td>
                                        <td class="bg-color-wh"><?= htmlspecialchars($act["nomtype"]) ?></td>
                                        <td class="bg-color-wh"><?= displayDate($act["date_debut"]) ?></td>
                                        <td class="bg-color-wh"><?= displayDate($act["date_fin"]) ?></td>
                                        <td class="border-reg"><?= htmlspecialchars($act["role"] ?? "Non renseigné") ?></td>
                                        <td class="bg-color-wh">
                                            <?php if (!is_null($act["tauxencadrement"])): ?>
                                                Encadrement : <?= htmlspecialchars($act["tauxencadrement"]) ?>%<br>
                                            <?php endif; ?>
                                            <?php if (!empty($act["nomcodirecteur"])): ?>
                                                Co-directeur : <?= htmlspecialchars($act["nomcodirecteur"]) ?>
                                                (<?= htmlspecialchars($act["tauxcodirecteur"] ?? "0") ?>%)<br>
                                            <?php endif; ?>
                                            <?php if (!empty($act["modefinancement"])): ?>
                                                <?= htmlspecialchars($act["modefinancement"]) ?><br>
                                            <?php endif; ?>
                                            <?php if (!empty($act["productionscientifique"])): ?>
                                                <?= nl2br(htmlspecialchars($act["productionscientifique"])) ?>
                                            <?php endif; ?>
                                        </td class="border-reg">
                                    </tr>
                                </tbody>
                            </table>
                        <?php } ?>
        
                        <div class="horizontal-placeholder"></div>
        
                        <!-- Téléchargement du rapport : la période est renvoyée dans des champs cachés -->
                        <form action="report_activity.php" method="post">
                            <input type="hidden" name="periode_debut" value="<?= htmlspecialchars($periode_debut) ?>">
                            <input type="hidden" name="periode_fin" value="<?= htmlspecialchars($periode_fin) ?>">

                            <div class="d-flex">
                                <div class="vertical-placeholder"></div>

                                <button class="link-2" type="submit" name="telecharger" value="pdf">Télécharger en PDF</button>

                                <div class="vertical-placeholder"></div>

                                <button class="link-2" type="submit" name="telecharger" value="tex">Télécharger en LaTeX (.tex)</button>

                                <div class="vertical-placeholder"></div>
                            </div>
                        </form>
        
                        <div class="horizontal-placeholder"></div>
                    </article>
                <?php endif; ?>
        
            </section>
        
            <div class="vertical-placeholder"></div>
        </section>
        
        <?php include $_PHP . "utils/shortcut/footer.php"; ?>
    </body>
</html>