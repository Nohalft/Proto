<?php
/** @var $activite*/
?>

<strong>Nom de l'activité :</strong>
<?= htmlspecialchars($activite["nomactivite"]) ?>
<div class="horizontal-placeholder"></div>

<strong>Type d'activité :</strong>
<?= htmlspecialchars($activite["nomtype"]) ?>
<div class="horizontal-placeholder"></div>

<strong>Catégorie :</strong>
<?= htmlspecialchars($activite["categorie"]) ?>
<div class="horizontal-placeholder"></div>

<strong>Date de début :</strong>
<?= htmlspecialchars($activite["date_debut"] ?? "Non spécifiée") ?>
<div class="horizontal-placeholder"></div>

<strong>Date de fin :</strong>
<?= htmlspecialchars($activite["date_fin"] ?? "Non spécifiée") ?>
<div class="horizontal-placeholder"></div>

<?php if ($activite['tauxencadrement']): ?>
    <strong>Taux d'encadrement :</strong>
    <?= htmlspecialchars($activite['tauxencadrement']) ?>%
    <div class="horizontal-placeholder"></div>
<?php endif; ?>

<?php if (!empty($activite['nomcodirecteur'])): ?>
    <strong>Co-directeur :</strong>
    <?= htmlspecialchars($activite['nomcodirecteur']) ?>
    <div class="horizontal-placeholder"></div>

    <strong>Taux du co-directeur :</strong>
    <?= htmlspecialchars($activite['tauxcodirecteur'] ?? '0') ?>%
    <div class="horizontal-placeholder"></div>
<?php endif; ?>

<?php if (!empty($activite['modefinancement'])): ?>
    <strong>Financement / Source / Organisme :</strong>
    <?= htmlspecialchars($activite['modefinancement']) ?>
    <div class="horizontal-placeholder"></div>
<?php endif; ?>

<?php if (!empty($activite['productionscientifique'])): ?>
    <strong>Production scientifique / Description :</strong>
    <?= nl2br(htmlspecialchars($activite['productionscientifique'])) ?>
    <div class="horizontal-placeholder"></div>
<?php endif; ?>
