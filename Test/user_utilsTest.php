<?php
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . "/../src/php/utils/user_utils.php";

class user_utilsTest extends TestCase
{
    protected PDO $pdo;

    /**
     * @throws Exception When there is an issue with the connection to the database.
     */
    protected function setUp(): void {
        $bdd = $GLOBALS['bdd'] ?? null;

        if (!($bdd instanceof PDO)) {
            $this->fail("Connexion BDD impossible : \$bdd vaut " . var_export($bdd, true));
        }

        $this->pdo = $bdd;
    }

    /* Since next 4 test use the result of getUserAttribut if those give the expected result
       getUserAttribut logically work as expected too. */
    #[Test]
    public function Test_getUserRolesName() {
        try {
            $this->assertSame(["Personnel", "Responsable de laboratoire"], getUserRolesName($this->pdo, 'dupont.marie'));
            $this->assertSame(["Gestionnaire administratif RH"], getUserRolesName($this->pdo, 'rh.martin'));
            $this->assertSame(["Personnel"], getUserRolesName($this->pdo, 'blanc.olivier'));
        }
        catch (Exception $e) {
            echo $e->getMessage();
        }
    }
    #[Test]
    public function Test_getUserRolesId() {
        $this->assertSame(["PE", "RL"], getUserRolesId($this->pdo,'dupont.marie'));
        $this->assertSame(["GRH"], getUserRolesId($this->pdo,'rh.martin'));
        $this->assertSame(["PE"], getUserRolesId($this->pdo,'blanc.olivier'));
    }
    #[Test]
    public function Test_getUserStatusName() {
        $this->assertSame("Gestionnaire administratif RH", getUserStatusName($this->pdo,'rh.martin'));
        $this->assertSame("Maître de conférences", getUserStatusName($this->pdo,'blanc.olivier'));
    }
    #[Test]
    public function Test_getUserStatusId() {
        $this->assertSame("GRH", getUserStatusId($this->pdo,'rh.martin'));
        $this->assertSame("MCF", getUserStatusId($this->pdo,'blanc.olivier'));
    }

    #[Test]
    public  function Test_getUserRattachements()
    {
        $this->assertSame(['Groupe Algèbre'],getUserRattachements($this->pdo,'blanc.olivier'));
        $this->assertSame([],getUserRattachements($this->pdo,'rh.martin'));
    }
}
