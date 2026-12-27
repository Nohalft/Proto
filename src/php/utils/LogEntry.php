<?php

namespace sae\php\utils;

use http\Exception\InvalidArgumentException;
use PDO;

class LogEntry
{
    public const ACTION_ADD = "ajout";
    public const ACTION_REMOVE = "retrait";
    public const ACTION_UPDATE = "maj";

    public const TYPE_ROLE = "role";
    public const TYPE_STATUS = "statut";
    public const TYPE_AFFILIATION = "rattachement";
    public const TYPE_QUOTA = "quotite";

    private string $elementId;
    private string $elementLibelle = '';
    private string $logType;
    private string $logAction;
    private string $authorUser;
    private ?string $targetUser = null;
    private ?string $oldValue = null;
    private ?string $newValue;
    private PDO $bdd;

    /**
     * Constructor, only use you need to bypass the type checks in add, remove and update
     * @param PDO $bdd the database
     * @param string $elementId the element id (idstructure, idattribut, ...)
     * @param string $type the type (LogEntry::TYPE_####)
     * @param string $action the action (LogEntry::ACTION_####)
     * @param string $author the user id making the change
     * @param string|null $value the new value (optional)
     */
    public function __construct(PDO $bdd, string $elementId, string $type, string $action, string $author, ?string $value = null)
    {
        $this->bdd = $bdd;
        $this->elementId = $elementId;
        $this->logType = $type;
        $this->logAction = $action;
        $this->authorUser = $author;
        $this->newValue = $value;
    }

    /**
     * Define the user targeted by the operation
     * @param string $uid the targeted user id
     * @return $this
     */
    public function target(string $uid): LogEntry
    {
        $this->targetUser = $uid;
        return $this;
    }

    /**
     * Initialize other values from the database.<br>
     * Call <strong>BEFORE</strong> updating database content
     * @return $this
     */
    public function prepare(): LogEntry
    {
        $this->elementLibelle = match ($this->logType) {
            self::TYPE_ROLE => $this->fetchOne("SELECT nom FROM attribut WHERE idattribut = :id AND typeattribut = 'role'", ["id" => $this->elementId]),
            self::TYPE_STATUS => $this->fetchOne("SELECT nom FROM attribut WHERE idattribut = :id AND typeattribut = 'statut'", ["id" => $this->elementId]),
            self::TYPE_AFFILIATION => $this->fetchOne("SELECT nom FROM structure WHERE  idstructure = :id", ["id" => (int)$this->elementId]),
            self::TYPE_QUOTA => "Quotité",
            default => null
        } ?? "";

        if ($this->logAction === self::ACTION_UPDATE && $this->targetUser !== null) {
            $this->oldValue = match ($this->logType) {
                self::TYPE_STATUS => $this->fetchOne("SELECT a.nom FROM fichepersonnel f 
                    JOIN attribut a ON a.idattribut = f.statut AND a.typeattribut = 'statut' WHERE f.utilisateur = :user", ["user" => $this->targetUser]),
                self::TYPE_QUOTA => $this->fetchOne("SELECT quotite::text FROM fichepersonnel WHERE utilisateur = :user", ["user" => $this->targetUser]),
                self::TYPE_AFFILIATION => $this->fetchMultiple("SELECT date_fin, quotite, estresponsable FROM rattachement WHERE utilisateur = :user AND structure = :struct", ["user" => $this->targetUser, "struct" => $this->elementId]),
                default => null
            };

            if ($this->logType === self::TYPE_STATUS) {
                $this->newValue = $this->elementLibelle;
            }
        }

        return $this;
    }

    public function targetAndPrepare(string $uid): LogEntry
    {
        $this->target($uid);
        return $this->prepare();
    }

    /**
     * Add the new log entry into the Historique table
     * @return void
     */
    public function push(): void
    {
        $prepare = $this->bdd->prepare("INSERT INTO historique (idelement, libellee, type, action, auteur, cible, ancienne, nouvelle)
            VALUES (:id, :lib, :type, :act, :aut, :tar, :old, :new)");
        $params = [
            "id" => $this->elementId,
            "lib" => $this->elementLibelle ?: "",
            "type" => $this->logType,
            "act" => $this->logAction,
            "aut" => $this->authorUser,
            "tar" => $this->targetUser ?: null,
            "old" => $this->oldValue ?: null,
            "new" => $this->newValue ?: null,
        ];
        $prepare->execute($params);
    }

    private function fetchOne(string $sql, array $params): ?string
    {
        $prepare = $this->bdd->prepare($sql);
        $prepare->execute($params);
        $v = $prepare->fetchColumn();
        return $v === false ? null : (string)$v;
    }

    private function fetchMultiple(string $sql, array $params): ?string
    {
        $prepare = $this->bdd->prepare($sql);
        $prepare->execute($params);
        $str = implode(", ", $prepare->fetch(PDO::FETCH_NUM));
        return "[" . $str . "]";
    }

    /**
     * Create an entry for logging the addition of an element
     * @param PDO $bdd the database
     * @param string $elementId the element id (idstructure, idattribut, ...)
     * @param string $type the type (LogEntry::TYPE_####)
     * @param string $author the user id making the change
     * @return LogEntry the base LogEntry
     */
    public static function add(PDO $bdd, string $elementId, string $type, string $author): LogEntry
    {
        if ($type === self::TYPE_QUOTA) {
            throw new InvalidArgumentException("Should not add quota, limited to update");
        } else if ($type === self::TYPE_STATUS) {
            throw new InvalidArgumentException("Should not add status, limited to update");
        }
        return new LogEntry($bdd, $elementId, $type, self::ACTION_ADD, $author);
    }

    /**
     * Create an entry for logging the removal of an element
     * @param PDO $bdd the database
     * @param string $elementId the element id (idstructure, idattribut, ...)
     * @param string $type the type (LogEntry::TYPE_####)
     * @param string $author the user id making the change
     * @return LogEntry the base LogEntry
     */
    public static function remove(PDO $bdd, string $elementId, string $type, string $author): LogEntry
    {
        if ($type === self::TYPE_QUOTA) {
            throw new InvalidArgumentException("Should not remove quota, limited to update");
        } else if ($type === self::TYPE_STATUS) {
            throw new InvalidArgumentException("Should not remove status, limited to update");
        }
        return new LogEntry($bdd, $elementId, $type, self::ACTION_REMOVE, $author);
    }

    /**
     * Creates an entry for logging an update to an element
     * @param PDO $bdd the database
     * @param string $elementId the element id (idstructure, idattribut, ...)
     * @param string $type the type (LogEntry::TYPE_####)
     * @param string $author the user id making the change
     * @param string|null $new the new value (optional)
     * @return LogEntry the base LogEntry
     */
    public static function update(PDO $bdd, string $elementId, string $type, string $author, ?string $new = null): LogEntry
    {
        if ($type === self::TYPE_ROLE) {
            throw new InvalidArgumentException("Should not update roles, limited to add and remove");
        }
        return new LogEntry($bdd, $elementId, $type, self::ACTION_UPDATE, $author, $new);
    }
}