<?php
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}

/**
 * @var $bdd PDO
 * @var $username
 * @var $activite_selectionnee
*/

$liste_activite = getUserActivities($bdd, $username);

?>
<?php if ($activite_selectionnee) { ?>
    <p>Remplissez uniquement les champs que vous souhaitez modifier (laissez les autres vides pour conserver leur valeur actuelle).</p>

    <!--suppress HtmlUnknownTarget -->
    <form class="max-width" action="modify_activity.php" method="post">
        <div class="d-flex flex-center flex-column form-fields">
            <input type="hidden" name="activityId" value="<?= htmlspecialchars($activite_selectionnee['idactivite']) ?>">

            <div class="d-flex flex-center flex-row">
                <label>
                    Type :
                    <input type="text" name="activityType" value="<?= htmlspecialchars($activite_selectionnee['nomtype']) ?>" disabled>
                </label>

                <div class="vertical-placeholder"></div>

                <label>
                    Nom de l'activité (actuel : <?= htmlspecialchars($activite_selectionnee['nomactivite']) ?>) :
                    <input type="text" name="activityName">
                </label>
            </div>

            <?php
            // 1. Encadrement doctoral et Thèses soutenues
            if ($activite_selectionnee['categorie'] == 'Encadrement doctoral' || $activite_selectionnee['nomtype'] == 'Thèse ou habilitation soutenue') { ?>
                <div class="d-flex flex-center flex-row">
                    <label>
                        Date de début (actuelle : <?= htmlspecialchars($activite_selectionnee['date_debut'] ?? 'aucune') ?>) :
                        <input type="date" name="startDate">
                    </label>

                    <div class="vertical-placeholder"></div>

                    <label>
                        Date de soutenance / fin (actuelle : <?= htmlspecialchars($activite_selectionnee['date_fin'] ?? 'aucune') ?>) :
                        <input type="date" name="endDate">
                    </label>
                </div>

                <div>
                    <label>
                        Nom du co-directeur (actuel : <?= htmlspecialchars($activite_selectionnee['nomcodirecteur'] ?? 'aucun') ?>) :
                        <input type="text" name="coDirectorName">
                    </label>
                </div>

                <div class="d-flex flex-center flex-row">
                    <label>
                        Taux d'encadrement % (actuel : <?= htmlspecialchars($activite_selectionnee['tauxencadrement'] ?? 'aucun') ?>) :
                        <input type="number" name="supervisionRatio" min="0" max="100">
                    </label>

                    <div class="vertical-placeholder"></div>

                    <label>
                        Taux du co-directeur % (actuel : <?= htmlspecialchars($activite_selectionnee['tauxcodirecteur'] ?? 'aucun') ?>) :
                        <input type="number" name="coDirectorRatio" min="0" max="100">
                    </label>
                </div>

                <div>
                    <label>
                        Mode de financement (actuel : <?= htmlspecialchars($activite_selectionnee['modefinancement'] ?? 'aucun') ?>) :
                        <input type="text" name="additionalInfo">
                    </label>
                </div>

                <div>
                    <label>
                        Production scientifique associée (actuelle : <?= htmlspecialchars($activite_selectionnee['productionscientifique'] ?? 'aucune') ?>) :
                        <textarea rows="3" name="scientificProductions"></textarea>
                    </label>
                </div>

            <?php
                // 2. Contrats et projets de recherche
            } elseif ($activite_selectionnee['categorie'] == 'Contrats et financements' || $activite_selectionnee['nomtype'] == 'Projet de recherche') { ?>
                <div class="d-flex flex-center flex-row">
                    <label>
                        Date de début du projet (actuelle : <?= htmlspecialchars($activite_selectionnee['date_debut'] ?? 'aucune') ?>) :
                        <input type="date" name="date_debut">
                    </label>

                    <div class="vertical-placeholder"></div>

                    <label>
                        Date de fin prévue (actuelle : <?= htmlspecialchars($activite_selectionnee['date_fin'] ?? 'aucune') ?>) :
                        <input type="date" name="date_fin">
                    </label>
                </div>

                <div>
                    <label>
                        Source de financement (actuelle : <?= htmlspecialchars($activite_selectionnee['modefinancement'] ?? 'aucune') ?>) :
                        <input type="text" name="modefinancement">
                    </label>
                </div>

                <div>
                    <label>
                        Partenaires et objectifs (actuels : <?= htmlspecialchars($activite_selectionnee['productionscientifique'] ?? 'aucun') ?>) :
                        <textarea name="productionscientifique"></textarea>
                    </label>
                </div>

            <?php
                // 3. Publications
            } elseif ($activite_selectionnee['categorie'] == 'Publications') { ?>
                <div>
                    <label>
                        Date de parution / conférence (actuelle : <?= htmlspecialchars($activite_selectionnee['date_debut'] ?? 'aucune') ?>) :
                        <input type="date" name="date_debut">
                    </label>
                </div>

                <div>
                    <label>
                        Journal / Conférence / Éditeur (actuel : <?= htmlspecialchars($activite_selectionnee['modefinancement'] ?? 'aucun') ?>) :
                        <input type="text" name="modefinancement">
                    </label>
                </div>

                <div>
                    <label>
                        Références bibliographiques - DOI, volume, pages (actuelles : <?= htmlspecialchars($activite_selectionnee['productionscientifique'] ?? 'aucune') ?>) :
                        <textarea name="productionscientifique"></textarea>
                    </label>
                </div>

            <?php
                // 4. Rayonnement et Responsabilités
            } elseif ($activite_selectionnee['categorie'] == 'Rayonnement' || $activite_selectionnee['categorie'] == 'Responsabilités') { ?>
                <div class="d-flex flex-center flex-row">
                    <label>
                        Date de début (actuelle : <?= htmlspecialchars($activite_selectionnee['date_debut'] ?? 'aucune') ?>) :
                        <input type="date" name="date_debut">
                    </label>

                    <div class="vertical-placeholder"></div>

                    <label>
                        Date de fin (actuelle : <?= htmlspecialchars($activite_selectionnee['date_fin'] ?? 'aucune') ?>) :
                        <input type="date" name="date_fin">
                    </label>
                </div>

                <div>
                    <label>
                        Organisme / Université / Instance (actuel : <?= htmlspecialchars($activite_selectionnee['modefinancement'] ?? 'aucun') ?>) :
                        <input type="text" name="modefinancement">
                    </label>
                </div>

                <div>
                    <label>
                        Description de la mission / du mandat (actuelle : <?= htmlspecialchars($activite_selectionnee['productionscientifique'] ?? 'aucune') ?>) :
                        <textarea name="productionscientifique"></textarea>
                    </label>
                </div>

            <?php
                // 5. Autres produits et activités collectives par défaut
            } else { ?>
                <div class="d-flex flex-center flex-row">
                    <label>
                        Date de début (actuelle : <?= htmlspecialchars($activite_selectionnee['date_debut'] ?? 'aucune') ?>) :
                        <input type="date" name="date_debut">
                    </label>

                    <div class="vertical-placeholder"></div>

                    <label>
                        Date de fin (actuelle : <?= htmlspecialchars($activite_selectionnee['date_fin'] ?? 'aucune') ?>) :
                        <input type="date" name="date_fin">
                    </label>
                </div>

                <div>
                    <label>
                        Détails / Description (actuels : <?= htmlspecialchars($activite_selectionnee['productionscientifique'] ?? 'aucun') ?>) :
                        <textarea name="productionscientifique"></textarea>
                    </label>
                </div>
            <?php } ?>
        </div>

        <div class="horizontal-placeholder"></div>

        <div>
            <button type="submit" name="modifier_activite">Modifier</button>
        </div>
    </form>
<?php } ?>