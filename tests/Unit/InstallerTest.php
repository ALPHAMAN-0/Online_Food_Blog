<?php

namespace Tests\Unit;

use Installer;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabase;

// MVC/database/Installer.php (used by install.php to set up the live database)
final class InstallerTest extends TestCase
{
    public function testSplitsStatementsAndDropsComments(): void
    {
        $sql = "-- heading\nCREATE TABLE a (id INT); # note\n/* block ; comment */ INSERT INTO a VALUES (1);\n\nSELECT 1";
        $this->assertSame(['CREATE TABLE a (id INT)', 'INSERT INTO a VALUES (1)', 'SELECT 1'], Installer::split_sql($sql));
    }

    public function testKeepsSemicolonsAndQuotesInsideStrings(): void
    {
        $sql = "INSERT INTO t VALUES ('a;b', 'grandma''s', \"x;y\", 'back\\'slash');INSERT INTO t VALUES ('-- not a comment')";
        $this->assertSame([
            "INSERT INTO t VALUES ('a;b', 'grandma''s', \"x;y\", 'back\\'slash')",
            "INSERT INTO t VALUES ('-- not a comment')",
        ], Installer::split_sql($sql));
    }

    public function testDoubleDashWithoutSpaceIsNotAComment(): void
    {
        $this->assertSame(['SELECT 5--3'], Installer::split_sql('SELECT 5--3;'));
    }

    public function testRecognisesStatementsForAnotherDatabase(): void
    {
        $this->assertTrue(Installer::targets_other_database('CREATE DATABASE IF NOT EXISTS online_food_blog'));
        $this->assertTrue(Installer::targets_other_database('use online_food_blog'));
        $this->assertFalse(Installer::targets_other_database('CREATE TABLE users (id INT)'));
        $this->assertFalse(Installer::targets_other_database('UPDATE users SET name = 1'));
    }

    public function testShippedSqlFilesSplitAsExpected(): void
    {
        $dir = TestDatabase::installDir();
        $schema = Installer::split_sql(file_get_contents("$dir/schema.sql"));
        $this->assertCount(9, $schema, 'CREATE DATABASE + USE + 7 tables');
        $this->assertCount(7, array_filter($schema, fn($s) => str_starts_with($s, 'CREATE TABLE')));

        $hosting = Installer::split_sql(file_get_contents("$dir/hosting.sql"));
        $this->assertCount(2, $hosting);

        $seed = Installer::split_sql(file_get_contents("$dir/seed.sql"));
        $this->assertCount(13, $seed, 'USE + 6 deletes + 6 inserts');
    }

    public function testInstallOnAnExistingDatabaseChangesNothing(): void
    {
        TestDatabase::reset();
        $before = TestDatabase::scalar('SELECT COUNT(*) FROM restaurants');
        $log = (new Installer(TestDatabase::pdo(), TestDatabase::installDir()))->install(true);
        $this->assertSame('schema: tables already exist, left as they are', $log[0]);
        $this->assertStringStartsWith('seed: skipped', $log[2]);
        $this->assertSame($before, TestDatabase::scalar('SELECT COUNT(*) FROM restaurants'));
    }

    public function testOldDemoPhotosAreFixedOnAnExistingDatabase(): void
    {
        // a database seeded before the fix still holds the old links
        TestDatabase::reset();
        $pdo = TestDatabase::pdo();
        $set = $pdo->prepare('UPDATE menu_items SET image_path = ? WHERE name = ?');
        foreach (Installer::SEED_PHOTO_FIXES as [$dish, $old]) {
            $set->execute([$old, $dish]);
        }
        $set->execute(['/media/42', 'Naan with Garlic Butter']); // an admin uploaded their own naan photo
        $tikka = TestDatabase::scalar("SELECT image_path FROM menu_items WHERE name = 'Chicken Tikka'");

        $log = (new Installer($pdo, TestDatabase::installDir()))->install(true);

        $this->assertContains('demo photos: fixed 3', $log);
        $photo = fn($dish) => TestDatabase::scalar('SELECT image_path FROM menu_items WHERE name = ' . $pdo->quote($dish));
        foreach (array_slice(Installer::SEED_PHOTO_FIXES, 0, 3) as [$dish, , $new]) {
            $this->assertSame($new, $photo($dish), $dish);
        }
        $this->assertSame('/media/42', $photo('Naan with Garlic Butter'), "an admin's photo is kept");
        $this->assertSame($tikka, $photo('Chicken Tikka'), 'only the named dish changes, even with the same old link');

        $again = (new Installer($pdo, TestDatabase::installDir()))->install(true);
        $this->assertContains('demo photos: fixed 0', $again, 'running again changes nothing');
        TestDatabase::reset();
    }

    public function testPhotoFixesMatchSeedSql(): void
    {
        // a fresh install and a fixed old install must end up with the same photos
        $seed = file_get_contents(TestDatabase::installDir() . '/seed.sql');
        foreach (Installer::SEED_PHOTO_FIXES as [$dish, $old, $new]) {
            $this->assertMatchesRegularExpression(
                '#\'' . preg_quote($dish, '#') . '\',[^(]*?\'' . preg_quote($new, '#') . '\'#s',
                $seed,
                "$dish uses the new photo in seed.sql"
            );
            $this->assertNotSame($old, $new);
        }
    }

    public function testAdminPasswordIsLeftAloneOnAnExistingDatabase(): void
    {
        // the container runs the installer on every start; it must not undo a changed password
        TestDatabase::reset();
        $log = (new Installer(TestDatabase::pdo(), TestDatabase::installDir()))->install(true, 'a-long-private-password');
        $this->assertNotContains('admin password: updated', $log);
        $this->assertTrue(password_verify('admin123', TestDatabase::scalar("SELECT password_hash FROM users WHERE id = 1")));
    }

    public function testAdminPasswordCanBeForcedOnAnExistingDatabase(): void
    {
        TestDatabase::reset();
        $log = (new Installer(TestDatabase::pdo(), TestDatabase::installDir()))->install(false, 'a-long-private-password', true);
        $this->assertContains('admin password: updated', $log);
        $hash = TestDatabase::scalar("SELECT password_hash FROM users WHERE email = 'admin@foodly.com'");
        $this->assertTrue(password_verify('a-long-private-password', $hash));
        $this->assertFalse(password_verify('admin123', $hash));
        TestDatabase::reset();
    }

    public function testFreshSeedGetsThePrivateAdminPassword(): void
    {
        $pdo = TestDatabase::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (TestDatabase::TABLES as $t) {
            $pdo->exec("DROP TABLE IF EXISTS `$t`");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

        $log = (new Installer($pdo, TestDatabase::installDir()))->install(true, 'first-boot-password');
        $this->assertSame('schema: ran 7 statements', $log[0]);
        $this->assertSame('seed: ran 12 statements', $log[2]);
        $this->assertContains('admin password: updated', $log);
        $this->assertTrue(password_verify('first-boot-password', TestDatabase::scalar("SELECT password_hash FROM users WHERE id = 1")));
        $this->assertTrue(password_verify('member123', TestDatabase::scalar("SELECT password_hash FROM users WHERE id = 2")), 'demo members keep the README password');
        TestDatabase::reset();
    }

    public function testInstallDoesNotRunWhileAnotherInstanceIsInstalling(): void
    {
        // another server instance (= another connection) is installing right now
        $other = db_connect(db_config());
        $this->assertSame(1, (int)$other->query("SELECT GET_LOCK('foodly_install', 1)")->fetchColumn());

        $installer = new Installer(TestDatabase::pdo(), TestDatabase::installDir());
        $installer->lock_timeout = 1;
        try {
            $installer->install(true);
            $this->fail('install must wait for the lock and give up when it stays busy');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Another install is still running', $e->getMessage());
        }

        $other->query("SELECT RELEASE_LOCK('foodly_install')")->fetchAll();
        $log = $installer->install(true);
        $this->assertStringStartsWith('schema:', $log[0], 'runs once the lock is free');
        $this->assertSame(1, (int)$other->query("SELECT GET_LOCK('foodly_install', 0)")->fetchColumn(), 'and releases it afterwards');
        $other->query("SELECT RELEASE_LOCK('foodly_install')")->fetchAll();
    }

    public function testFreshInstallCreatesEveryTableAndSeed(): void
    {
        // the bootstrap ran a fresh install; check the result
        foreach (TestDatabase::TABLES as $t) {
            $this->assertTrue((new Installer(TestDatabase::pdo()))->table_exists($t), "table $t");
        }
        TestDatabase::reset();
        $this->assertSame(3, (int)TestDatabase::scalar('SELECT COUNT(*) FROM users'));
        $this->assertSame(3, (int)TestDatabase::scalar('SELECT COUNT(*) FROM restaurants'));
        $this->assertSame(9, (int)TestDatabase::scalar('SELECT COUNT(*) FROM menu_items'));
        $this->assertSame(4, (int)TestDatabase::scalar('SELECT COUNT(*) FROM reviews'));
        $this->assertSame(1, (int)TestDatabase::scalar('SELECT COUNT(*) FROM food_experience_posts'));
        $this->assertSame(1, (int)TestDatabase::scalar('SELECT COUNT(*) FROM food_experience_comments'));
        $this->assertTrue(password_verify('admin123', TestDatabase::scalar("SELECT password_hash FROM users WHERE id = 1")));
        $this->assertTrue(password_verify('member123', TestDatabase::scalar("SELECT password_hash FROM users WHERE id = 2")));
    }
}
