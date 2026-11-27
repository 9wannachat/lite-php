<?php

declare(strict_types=1);

use LitePHP\Database\Database;
use LitePHP\Database\Migration\Migrator;
use LitePHP\Database\Migration\Schema;

$writeMigration = static function (string $directory, string $id, array $up, array $down = [], string $safety = 'safe'): string {
    $json = json_encode(['safety' => $safety, 'up' => $up, 'down' => $down], JSON_THROW_ON_ERROR);
    if (file_put_contents("$directory/$id.json", $json) !== strlen($json)) {
        throw new RuntimeException('Could not write migration fixture.');
    }
    return hash('sha256', $json);
};

foreach ($databaseTargets as $name => $connection) {
    $test("$name migration policy, batch rollback, history, and checksum detection", static function () use ($connection, $expect, $throws, $withTemp, $writeMigration): void {
        $withTemp(static function (string $directory) use ($connection, $expect, $throws, $writeMigration): void {
            $pdo = (new Database(['default' => $connection]))->connection();
            $scope = 'test-' . bin2hex(random_bytes(5));
            $table = 'fixture_' . substr(hash('sha256', $scope), 0, 12);
            $runner = new Migrator($pdo, $directory, $scope);
            $create = '20261127000000_create_items';
            $add = '20261127000001_add_label';
            $column = ['name' => 'label', 'type' => 'string', 'length' => 42];
            $createOp = [
                'op' => 'create-table', 'table' => $table,
                'columns' => [['name' => 'id', 'type' => 'integer', 'nullable' => false]],
                'primary' => ['id'],
            ];
            $createHash = $writeMigration($directory, $create, [$createOp], [['op' => 'drop-table', 'table' => $table]]);
            $expect($runner->status()[0]['state'], 'pending');
            $expect($runner->migrate('disabled'), []);
            $throws(RuntimeException::class, static fn () => $runner->migrate('safe-auto'));
            $throws(RuntimeException::class, static fn () => $runner->migrate('auto', [$create => str_repeat('0', 64)]));
            $expect($runner->migrate('safe-auto', [$create => $createHash]), [$create]);
            $expect($runner->migrate(), []);

            $pdo->exec("INSERT INTO $table (id) VALUES (7)");
            $addHash = $writeMigration($directory, $add, [['op' => 'add-column', 'table' => $table, 'column' => $column]],
                [['op' => 'drop-column', 'table' => $table, 'name' => 'label']]);
            $expect($runner->migrate('safe-auto', [$add => $addHash]), [$add]);
            $expect((int) $pdo->query("SELECT id FROM $table")->fetchColumn(), 7);
            $expect($runner->status()[1]['batch'], 2);
            $throws(RuntimeException::class, static fn () => $runner->rollback());
            $expect($runner->rollback([$add => $addHash], 'isolated fixture checkpoint'), [$add]);
            $expect($runner->status()[1]['state'], 'pending');
            $expect((int) $pdo->query("SELECT id FROM $table")->fetchColumn(), 7);
            $expect($runner->migrate('manual'), [$add]);
            $expect($runner->status()[1]['batch'], 4);
            $expect(in_array('reverted', array_column($runner->history(), 'state'), true), true);

            $index = '20261127000002_index_items';
            $indexName = $table . '_id_unique';
            $indexHash = $writeMigration($directory, $index,
                [['op' => 'create-index', 'table' => $table, 'name' => $indexName, 'columns' => ['id'], 'unique' => true]],
                [['op' => 'drop-index', 'table' => $table, 'name' => $indexName]]);
            $throws(RuntimeException::class, static fn () => $runner->migrate('safe-auto', [$index => $indexHash]));
            $expect($runner->migrate('auto', [$index => $indexHash]), [$index]);
            $expect($runner->rollback([$index => $indexHash], 'isolated fixture checkpoint'), [$index]);

            $path = "$directory/$add.json";
            file_put_contents($path, "{invalid");
            $expect($runner->status()[1]['state'], 'changed');
            $throws(RuntimeException::class, static fn () => $runner->migrate());
            $throws(RuntimeException::class, static fn () => $runner->rollback());
            unlink($path);
            $expect($runner->status()[1]['state'], 'missing');

            $key = substr(hash('sha256', $scope), 0, 16);
            $pdo->exec("DROP TABLE $table");
            $pdo->exec("DROP TABLE IF EXISTS litephp_migration_state_$key");
            $pdo->exec("DROP TABLE IF EXISTS litephp_migration_events_$key");
        });
    });

    $test("$name failed migration recovery and database locking", static function () use ($connection, $expect, $throws, $withTemp, $writeMigration): void {
        $withTemp(static function (string $directory) use ($connection, $expect, $throws, $writeMigration): void {
            $settings = $connection;
            if ($settings[0] === 'sqlite::memory:') {
                $settings[0] = 'sqlite:' . $directory . '/testing.sqlite';
            }
            $database = new Database(['default' => $settings, 'holder' => $settings]);
            $pdo = $database->connection();
            $holder = $database->connection('holder');
            $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $scope = 'test-' . bin2hex(random_bytes(5));
            $key = substr(hash('sha256', $scope), 0, 16);
            $table = 'fixture_' . substr($key, 0, 12);
            $runner = new Migrator($pdo, $directory, $scope);
            $id = '20261127000002_two_ops';
            $create = ['op' => 'create-table', 'table' => $table, 'columns' => [['name' => 'id', 'type' => 'integer']]];
            $hash = $writeMigration($directory, $id, [$create, $create]);

            if ($driver === 'sqlite') {
                $pdo->exec('PRAGMA busy_timeout = 30');
                $holder->exec('BEGIN IMMEDIATE');
                $throws(PDOException::class, static fn () => $runner->migrate());
                $holder->exec('ROLLBACK');
            } elseif ($driver === 'mysql') {
                $schema = $holder->query('SELECT DATABASE()')->fetchColumn();
                $lock = 'litephp_' . substr(hash('sha256', "$schema:$key"), 0, 48);
                $expect((int) $holder->query("SELECT GET_LOCK('$lock', 0)")->fetchColumn(), 1);
                $throws(RuntimeException::class, static fn () => $runner->migrate());
                $holder->query("SELECT RELEASE_LOCK('$lock')");
            } else {
                $schema = $holder->query('SELECT current_schema()')->fetchColumn();
                $parts = array_values(unpack('N2', hash('sha256', "$schema:$key", true)));
                [$a, $b] = array_map(static fn (int $value): int => $value >= 0x80000000 ? $value - 0x100000000 : $value, $parts);
                $holder->query("SELECT pg_advisory_lock($a, $b)");
                $throws(RuntimeException::class, static fn () => $runner->migrate());
                $holder->query("SELECT pg_advisory_unlock($a, $b)");
            }

            $throws(RuntimeException::class, static fn () => $runner->migrate('safe-auto', [$id => $hash]));
            $expect($runner->status()[0]['state'], $driver === 'mysql' ? 'failed' : 'pending');
            if ($driver === 'mysql') {
                $expect((int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn(), 0);
                $throws(RuntimeException::class, static fn () => $runner->migrate());
                $throws(RuntimeException::class, static fn () => $runner->resolveFailure($id, 'reverted', str_repeat('0', 64), 'fixture'));
                $pdo->exec("DROP TABLE $table");
                $runner->resolveFailure($id, 'reverted', $hash, 'fixture restore complete');
                $expect($runner->status()[0]['state'], 'pending');
                $expect(in_array('resolved-reverted', array_column($runner->history(), 'state'), true), true);
            } else {
                $throws(PDOException::class, static fn () => $pdo->query("SELECT COUNT(*) FROM $table"));
            }

            $pdo->exec("DROP TABLE IF EXISTS litephp_migration_state_$key");
            $pdo->exec("DROP TABLE IF EXISTS litephp_migration_events_$key");
        });
    });
}

$test('Migration schema rejects arbitrary SQL, invalid identifiers, symlinks, and automatic destructive operations', static function () use ($expect, $throws, $withTemp, $writeMigration): void {
    $withTemp(static function (string $directory) use ($expect, $throws, $writeMigration): void {
        $pdo = new PDO('sqlite::memory:');
        $schema = new Schema($pdo);
        $throws(InvalidArgumentException::class, static fn () => $schema->compile(['op' => 'drop-table', 'table' => 'unsafe name']));
        $throws(InvalidArgumentException::class, static fn () => $schema->compile(['op' => 'sql', 'table' => 'demo', 'sql' => 'SELECT 1']));
        $throws(InvalidArgumentException::class, static fn () => $schema->compile(['op' => 'drop-table', 'table' => 'litephp_migration_state_example']));

        $runner = new Migrator($pdo, $directory);
        $id = '20261127000003_drop_demo';
        $pdo->exec('CREATE TABLE demo (value INTEGER)');
        $pdo->exec('INSERT INTO demo VALUES (9)');
        $hash = $writeMigration($directory, $id, [['op' => 'drop-table', 'table' => 'demo']], [], 'manual');
        $throws(RuntimeException::class, static fn () => $runner->migrate('auto', [$id => $hash], 'fallback plan'));
        $throws(RuntimeException::class, static fn () => $runner->migrate('manual', [$id => $hash]));
        $expect((int) $pdo->query('SELECT value FROM demo')->fetchColumn(), 9);

        file_put_contents("$directory/20261127000004_invalid.json", '{');
        $expect($runner->status()[1]['state'], 'invalid');
        $link = "$directory/20261127000005_link.json";
        symlink("$directory/$id.json", $link);
        $throws(RuntimeException::class, static fn () => $runner->status());
    });
});
