<?php
/** @noinspection PhpIncludeInspection */
// ==================================================================================
// This is a template for regular a model file.
// ==================================================================================
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(403);
    exit("Accès interdit");
}
// ==================================================================================
/**Variable declaration.
 * <br>
 * Main variables:
 * @var $bdd PDO The database connection.
 * @var $page_state integer The current state of the page.
 * <br><br>
 * Other variables:
 * @var $username string The user's id (its username).
 */

// Basic page state
$state_default = 0;     // Everything is fine
$state_success = 1;     // It work GG
$state_error   = -1;    // Skill issue

// Advanced page state
$state_EmptyInputFormat= -2;    // One of the field wasn't filled properly
$state_duplicateIssue  = -3;    // A type or category with the same name already exist
$state_unchangedIssue  = -4;    // Nothing was changed while updating
// ==================================================================================
/**
 * Handel the creation of a new type or category.
 */
if (isset($_POST["adding"])) {
    /**
     * Handel category creation.
     */
    if (isset($_POST["newCategory"])) {
        $category = trim($_POST["category"] ?? "");
        if ($category === "") {
            $page_state = $state_EmptyInputFormat;
        }
        else {
            if (getCategoryByName($bdd, $category)) {
                // Check if the category already existe
                $page_state = $state_duplicateIssue;
            }
            else {
                // Add the new category to the database
                $bdd->beginTransaction();
                try {
                    addCategory($bdd, $category);
                    $bdd->commit();
                    $page_state = $state_success;
                }
                catch (PDOException $e) {
                    $bdd->rollBack();
                    error_log($e->getMessage());
                    $page_state = $state_error;
                }
            }
        }
    }
    /**
     * Handel type creation.
     */
    if (isset($_POST["newType"])) {
        $nomType   = trim($_POST["type"]    ?? "");
        $idCategory= trim($_POST["category"]?? "");
        if ($nomType === "" || $idCategory === "") {
            $page_state = $state_EmptyInputFormat;
        }
        else {
            if (getTypeByName($bdd, $nomType)) {
                // Check if the type already existe
                $page_state = $state_duplicateIssue;
            }
            else {
                // Add the new type to the database
                $bdd->beginTransaction();
                try {
                    addCatalogueEntry($bdd, $idCategory, addType($bdd, $nomType));
                    $bdd->commit();
                    $page_state = $state_success;
                }
                catch (PDOException $e) {
                    $bdd->rollBack();
                    error_log($e->getMessage());
                    $page_state = $state_error;
                }
            }
        }
    }
}
// ==================================================================================
/**
 * Handel the modification of a new type or category
 */
if (isset($_POST["updating"])) {
    /**
     * Handel category creation.
     */
    if (isset($_POST["uptCategory"])) {
        $newName   = trim($_POST["newName"]   ?? "");
        $idCategory= trim($_POST["categoryId"]?? "");
        if ($newName === "" || $idCategory === "") {
            $page_state = $state_EmptyInputFormat;
        }
        else {
            if (getCategoryByID($bdd, $idCategory) == $newName) {
                $page_state = $state_unchangedIssue;
            }
            elseif (getCategoryByName($bdd, $newName)) {
                $page_state = $state_duplicateIssue;
            }
            else {
                $bdd->beginTransaction();
                try {
                    updateCategoryName($bdd, $idCategory, $newName);
                    $bdd->commit();
                    $page_state = $state_success;
                }
                catch (PDOException $e) {
                    $bdd->rollBack();
                    error_log($e->getMessage());
                    $page_state = $state_error;
                }
            }
        }
    }
    /**
     * Handel type creation.
     */
    if (isset($_POST["uptType"])) {
        $newName= trim($_POST["newName"]?? "");
        $idType = trim($_POST["typeId"] ?? "");
        if ($newName === "" || $idType === "") {
            $page_state = $state_EmptyInputFormat;
        }
        else {
            if (getTypeByID($bdd, $idType) == $newName) {
                $page_state = $state_unchangedIssue;
            }
            elseif (getTypeByName($bdd, $newName)) {
                $page_state = $state_duplicateIssue;
            }
            else {
                $bdd->beginTransaction();
                try {
                    updateTypeName($bdd, $idType, $newName);
                    $bdd->commit();
                    $page_state = $state_success;
                }
                catch (PDOException $e) {
                    $bdd->rollBack();
                    error_log($e->getMessage());
                    $page_state = $state_error;
                }
            }
        }
    }
}