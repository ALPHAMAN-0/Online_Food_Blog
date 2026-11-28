<?php
// Creates the tables (schema.sql + hosting.sql) and optionally loads seed.sql
// into whatever database db_config() points at. Used by install.php and the tests.

class Installer
{
    private PDO $pdo;
    private string $dir;
    public int $lock_timeout = 20; // seconds to wait for another instance's install (start.sh allows 25)

    // demo photos that seed.sql used to ship and that were broken or showed the wrong dish:
    // [dish, old url, new url]. Databases seeded before the fix still hold the old url.
    public const SEED_PHOTO_FIXES = [
        ['Hilsa Paturi',            'https://images.unsplash.com/photo-1626777553635-08c1d1d895f3?auto=format&fit=crop&w=900&q=80', 'https://images.unsplash.com/photo-1786222084052-fb6f27bfb135?auto=format&fit=crop&w=900&q=80'], // 404
        ['Mango Sticky Rice',       'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=900&q=80', 'https://images.unsplash.com/photo-1711161988375-da7eff032e45?auto=format&fit=crop&w=900&q=80'], // was strawberry desserts
        ['Mutton Sheekh',           'https://images.unsplash.com/photo-1599487488170-d11ec9c172f0?auto=format&fit=crop&w=900&q=80', 'https://images.unsplash.com/photo-1708782341231-426344114ace?auto=format&fit=crop&w=900&q=80'], // was the Chicken Tikka photo
        ['Naan with Garlic Butter', 'https://images.unsplash.com/photo-1633945274405-b6c8069047b0?auto=format&fit=crop&w=900&q=80', 'https://images.unsplash.com/photo-1756821752957-00bfcadc3748?auto=format&fit=crop&w=900&q=80'], // was biryani
    ];

    public function __construct(PDO $pdo, ?string $dir = null)
    {
        $this->pdo = $pdo;
        $this->dir = $dir ?? __DIR__;
    }

    // split a .sql file into single statements; understands quotes and comments
    public static function split_sql(string $sql): array
    {
        $out = [];
        $buf = '';
        $len = strlen($sql);
        $quote = null;
        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            if ($quote !== null) {
                $buf .= $c;
                if ($c === '\\' && $quote !== '`' && $i + 1 < $len) {
                    $buf .= $sql[++$i];
                } elseif ($c === $quote) {
                    if ($i + 1 < $len && $sql[$i + 1] === $quote) {
                        $buf .= $sql[++$i]; // '' inside a string
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }
            $next = $i + 1 < $len ? $sql[$i + 1] : '';
            $after = $i + 2 < $len ? $sql[$i + 2] : "\n";
            if (($c === '-' && $next === '-' && ctype_space($after)) || $c === '#') {
                $eol = strpos($sql, "\n", $i);
                $i = $eol === false ? $len : $eol;
                $buf .= "\n";
                continue;
            }
            if ($c === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i = $end === false ? $len : $end + 1;
                $buf .= ' ';
                continue;
            }
            if ($c === "'" || $c === '"' || $c === '`') {
                $quote = $c;
            } elseif ($c === ';') {
                if (trim($buf) !== '') $out[] = trim($buf);
                $buf = '';
                continue;
            }
            $buf .= $c;
        }
        if (trim($buf) !== '') $out[] = trim($buf);
        return $out;
    }

    // schema.sql / seed.sql hard-code "online_food_blog"; we use the configured database instead
    public static function targets_other_database(string $stmt): bool
    {
        return (bool)preg_match('/^(CREATE\s+(DATABASE|SCHEMA)|USE)\b/i', $stmt);
    }

    public function run_file(string $file): int
    {
        $n = 0;
        foreach (self::split_sql(file_get_contents($this->dir . '/' . $file)) as $stmt) {
            if (self::targets_other_database($stmt)) continue;
            $this->pdo->exec($stmt);
            $n++;
        }
        return $n;
    }

    public function table_exists(string $table): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?"
        );
        $stmt->execute([$table]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // returns a list of what was done, for printing.
    // $admin_password replaces the public demo password of admin@foodly.com, but only
    // right after seeding (so a restart never undoes a password the admin changed),
    // unless $force_admin_password is set.
    public function install(bool $seed = false, ?string $admin_password = null, bool $force_admin_password = false): array
    {
        // several serverless instances can start at the same moment; without a
        // lock two of them could both see an empty database and both seed it
        $locked = (int)$this->pdo->query("SELECT GET_LOCK('foodly_install', " . (int)$this->lock_timeout . ")")->fetchColumn() === 1;
        if (!$locked) {
            throw new RuntimeException('Another install is still running (lock foodly_install busy).');
        }
        try {
            return $this->install_locked($seed, $admin_password, $force_admin_password);
        } finally {
            $this->pdo->query("SELECT RELEASE_LOCK('foodly_install')")->fetchAll();
        }
    }

    private function install_locked(bool $seed, ?string $admin_password, bool $force_admin_password): array
    {
        $log = [];
        if ($this->table_exists('users')) {
            $log[] = 'schema: tables already exist, left as they are';
        } else {
            $log[] = 'schema: ran ' . $this->run_file('schema.sql') . ' statements';
        }
        $log[] = 'hosting tables: ran ' . $this->run_file('hosting.sql') . ' statements';

        $seeded = false;
        if ($seed) {
            $users = (int)$this->pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
            if ($users > 0) {
                $log[] = "seed: skipped, database already has $users users";
            } else {
                $log[] = 'seed: ran ' . $this->run_file('seed.sql') . ' statements';
                $seeded = true;
            }
        }

        $log[] = 'demo photos: fixed ' . $this->fix_seed_photos();

        if ($admin_password !== null && $admin_password !== '' && ($seeded || $force_admin_password)) {
            $stmt = $this->pdo->prepare("UPDATE users SET password_hash = ? WHERE email = 'admin@foodly.com' AND role = 'admin'");
            $stmt->execute([password_hash($admin_password, PASSWORD_DEFAULT)]);
            $log[] = 'admin password: ' . ($stmt->rowCount() ? 'updated' : 'admin@foodly.com not found');
        }
        return $log;
    }

    // swap the old demo photos for the fixed ones. Only a row that still has the exact
    // old url for that dish is changed, so a photo an admin picked is never touched.
    public function fix_seed_photos(): int
    {
        $stmt = $this->pdo->prepare("UPDATE menu_items SET image_path = ? WHERE name = ? AND image_path = ?");
        $n = 0;
        foreach (self::SEED_PHOTO_FIXES as [$dish, $old, $new]) {
            $stmt->execute([$new, $dish, $old]);
            $n += $stmt->rowCount();
        }
        return $n;
    }
}
