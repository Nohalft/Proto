<?php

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
 * Get a category's id from its name.
 * @param PDO $bdd The connection to the database.
 * @param string $name The category's name.
 * @return string The category's id.
 */
function getCategoryByName(PDO $bdd, string $name):string
{
    return prepareAndExecute($bdd,"SELECT idcategorie FROM categorie WHERE LOWER(nom) = LOWER(?)", [$name])->fetch()['idcategorie'];
}

/**
 * Get a category's name from its id.
 * @param PDO $bdd The connection to the database.
 * @param string $id The category's id.
 * @return string The category's name.
 */
function getCategoryByID(PDO $bdd, string $id):string
{
    return prepareAndExecute($bdd,"SELECT nom FROM categorie WHERE idcategorie = ?", [$id])->fetch()['idcategorie'];
}

/**
 * Get a type's id from its name.
 * @param PDO $bdd The connection to the database.
 * @param string $name The type's name.
 * @return string The type's id.
 */
function getTypeByName(PDO $bdd, string $name):string
{
    return prepareAndExecute($bdd,"SELECT idtype FROM type WHERE LOWER(nom) = LOWER(?)", [$name])->fetch()['idcategorie'];
}

/**
 * Get a type's name from its id.
 * @param PDO $bdd The connection to the database.
 * @param string $id The type's id.
 * @return string The type's name.
 */
function getTypeByid(PDO $bdd, string $id):string
{
    return prepareAndExecute($bdd,"SELECT nom FROM type WHERE idtype = ?", [$id])->fetch()['idcategorie'];
}

/**
 * Get all the type associated with a category.
 * @param PDO $bdd The connection to the database.
 * @param string $cat The category's ID.
 * @return array The types' IDs.
 */
function getTypeByCategorie(PDO $bdd, string $cat):array
{
    return prepareAndExecute($bdd,"SELECT idtype FROM catalogue WHERE idcategorie = ?", [$cat])->fetchAll();
}

/**
 * Get the category which the type is associated with.
 * @param PDO $bdd The connection to the database.
 * @param string $type The type's ID.
 * @return array The category's ID.
 */
function getCategorieByType(PDO $bdd, string $type):array
{
    return prepareAndExecute($bdd,"SELECT idcategorie FROM catalogue WHERE idtype = ?", [$type])->fetch();
}

function getCatalogueEntry(PDO $bdd, string $cat, string $type):array
{
    return prepareAndExecute($bdd,"SELECT * FROM catalogue WHERE idcategorie = ? AND idtype = ?", [$cat, $type])->fetch();
}
