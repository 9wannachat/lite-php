<?php

declare(strict_types=1);

namespace LitePHP\Database\Migration;

use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class Migrator
{
    private readonly string $driver;
    private readonly string $key;
    private readonly string $ledger;
    private readonly string $events;
    private readonly Schema $schema;

    public function __construct(
        private readonly PDO $pdo,
        private readonly string $directory,
        string $scope = 'litephp',
    ) {
        if ($scope === '' || $pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION) {
            throw new InvalidArgumentException('Migrations require a scope and a PDO connection in exception mode.');
        }
        $this->driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $this->schema = new Schema($pdo);
        $this->key = substr(hash('sha256', $scope), 0, 16);
        $this->ledger = 'litephp_migration_state_' . $this->key;
        $this->events = 'litephp_migration_events_' . $this->key;
    }

    /** Read migration and recorded state, including any interrupted non-transactional DDL. */
    public function status(): array
    {
        return $this->withLock(fn (): array => $this->describe(
            $this->discover(),
            $this->hasMetadata() ? $this->records() : [],
        ), initialize: false);
    }

    /** Read durable successful and recovery events, ordered by batch and sequence. */
    public function history(): array
    {
        return $this->withLock(function (): array {
            if (!$this->hasMetadata()) {
                return [];
            }
            return $this->pdo->query("SELECT id, checksum, batch, state, occurred_at
                FROM {$this->events} ORDER BY batch, sequence_no")->fetchAll(PDO::FETCH_ASSOC);
        }, initialize: false);
    }

    /** Apply outstanding migrations in lexical ID order and return the applied IDs. */
    public function migrate(string $mode = 'manual', array $approvedChecksums = [], ?string $recoveryPlan = null): array
    {
        if (!in_array($mode, ['manual', 'safe-auto', 'auto', 'disabled'], true)) {
            throw new InvalidArgumentException('Unsupported migration policy.');
        }
        if ($mode === 'disabled') {
            return [];
        }

        return $this->withLock(function () use ($mode, $approvedChecksums, $recoveryPlan): array {
            $migrations = $this->discover();
            $records = $this->records();
            $this->assertConsistent($migrations, $records);
            $pending = [];
            foreach ($migrations as $id => $migration) {
                if (($records[$id]['state'] ?? null) !== 'applied') {
                    $this->authorize($migration, 'up', $mode, $approvedChecksums, $recoveryPlan);
                    $pending[$id] = $migration;
                }
            }
            $batch = $this->nextBatch();

            foreach ($pending as $id => $migration) {
                $this->apply($migration, 'up', $batch, isset($records[$id]));
            }
            return array_keys($pending);
        });
    }

    /** Revert the last applied batch in reverse order and return the reverted IDs. */
    public function rollback(array $approvedChecksums = [], ?string $recoveryPlan = null): array
    {
        return $this->withLock(function () use ($approvedChecksums, $recoveryPlan): array {
            $migrations = $this->discover();
            $records = $this->records();
            $this->assertConsistent($migrations, $records);
            $batch = 0;
            foreach ($records as $record) {
                if ($record['state'] === 'applied') {
                    $batch = max($batch, (int) $record['batch']);
                }
            }
            if ($batch === 0) {
                return [];
            }

            $reverting = [];
            foreach (array_reverse($records, true) as $id => $record) {
                if ($record['state'] !== 'applied' || (int) $record['batch'] !== $batch) {
                    continue;
                }
                $migration = $migrations[$id];
                if ($migration['down'] === []) {
                    throw new RuntimeException("Migration $id has no reversible operations.");
                }
                $this->authorize($migration, 'down', 'manual', $approvedChecksums, $recoveryPlan);
                $reverting[$id] = $migration;
            }

            $rollbackBatch = $this->nextBatch();
            foreach ($reverting as $migration) {
                $this->apply($migration, 'down', $rollbackBatch, true, $batch);
            }
            return array_keys($reverting);
        });
    }

    /** Record the operator's verified outcome after externally repairing a failed MySQL-family migration. */
    public function resolveFailure(string $id, string $state, string $approvedChecksum, string $recoveryPlan): void
    {
        if (!in_array($state, ['applied', 'reverted'], true) || trim($recoveryPlan) === '') {
            throw new InvalidArgumentException('Expected an applied or reverted recovery state and a recovery-plan reference.');
        }
        $this->withLock(function () use ($id, $state, $approvedChecksum): void {
            $migrations = $this->discover();
            $record = $this->records()[$id] ?? null;
            if ($record === null || !in_array($record['state'], ['applying', 'failed'], true)
                || !isset($migrations[$id]) || isset($migrations[$id]['error']) || !hash_equals($record['checksum'], $migrations[$id]['checksum'])
                || !hash_equals($record['checksum'], $approvedChecksum)) {
                throw new RuntimeException('Only an interrupted migration with its original checksum can be resolved.');
            }
            $batch = (int) $record['batch'];
            $this->transition($migrations[$id], $state, $this->nextBatch(), $record['direction'], true, 'resolved-' . $state, $batch);
        });
    }

    private function discover(): array
    {
        if (is_link($this->directory)) {
            throw new RuntimeException('Migration directories cannot be symbolic links.');
        }
        if (!is_dir($this->directory)) {
            if (file_exists($this->directory)) {
                throw new RuntimeException('Migration path must be a directory.');
            }
            return [];
        }
        if (!is_readable($this->directory)) {
            throw new RuntimeException('Migration directory is not readable.');
        }
        $path = realpath($this->directory);
        if ($path === false) {
            throw new RuntimeException('Could not resolve the migration directory.');
        }
        $migrations = [];
        foreach (new \DirectoryIterator($path) as $entry) {
            $name = $entry->getFilename();
            if (!str_ends_with($name, '.json')) {
                continue;
            }
            if ($entry->isLink() || !$entry->isFile() || !preg_match('/^([0-9]{8,20}_[a-z][a-z0-9_]{0,99})\.json$/D', $name, $matches)) {
                throw new RuntimeException("Invalid migration filename $name.");
            }
            $id = $matches[1];
            $content = file_get_contents($entry->getPathname(), length: 1_048_577);
            if ($content === false || strlen($content) > 1_048_576) {
                throw new RuntimeException("Migration $id is unreadable or exceeds 1 MiB.");
            }
            $checksum = hash('sha256', $content);
            try {
                $data = json_decode($content, true, 32, JSON_THROW_ON_ERROR);
                if (!is_array($data) || array_diff(array_keys($data), ['safety', 'up', 'down']) !== []
                    || !in_array($data['safety'] ?? null, ['safe', 'manual'], true)
                    || !is_array($data['up'] ?? null) || !array_is_list($data['up']) || $data['up'] === []
                    || !is_array($data['down'] ?? null) || !array_is_list($data['down'])) {
                    throw new InvalidArgumentException('Expected a safety classification, up operations, and down operations.');
                }
                $migrations[$id] = [
                    'id' => $id, 'checksum' => $checksum, 'safety' => $data['safety'],
                    'up' => array_map($this->schema->compile(...), $data['up']),
                    'down' => array_map($this->schema->compile(...), $data['down']),
                ];
            } catch (Throwable $error) {
                $migrations[$id] = [
                    'id' => $id, 'checksum' => $checksum, 'safety' => null,
                    'up' => [], 'down' => [], 'error' => $error->getMessage(),
                ];
            }
        }
        ksort($migrations, SORT_STRING);
        return $migrations;
    }

    private function authorize(array $migration, string $direction, string $mode, array $approved, ?string $plan): void
    {
        $id = $migration['id'];
        $approvedHash = $approved[$id] ?? null;
        $reviewed = is_string($approvedHash) && hash_equals($migration['checksum'], $approvedHash);
        $requiresPlan = $migration['safety'] === 'manual';
        foreach ($migration[$direction] as $operation) {
            $requiresPlan = $requiresPlan || !$operation['additive'];
            if ($mode !== 'manual' && (!$operation['additive'] || ($mode === 'safe-auto' && !$operation['conservative']))) {
                throw new RuntimeException("Migration $id contains an operation disallowed by $mode.");
            }
        }
        if ($mode !== 'manual' && (!$reviewed || $requiresPlan)) {
            throw new RuntimeException("Migration $id requires a reviewed checksum and automatic-safe classification.");
        }
        if ($requiresPlan && (!$reviewed || $plan === null || trim($plan) === '')) {
            throw new RuntimeException("Migration $id requires a reviewed checksum and a recovery-plan reference.");
        }
    }

    private function assertConsistent(array $migrations, array $records): void
    {
        $latest = '';
        foreach ($this->describe($migrations, $records) as $entry) {
            switch ($entry['state']) {
                case 'invalid':
                    throw new RuntimeException("Invalid migration {$entry['id']}: {$entry['error']}");
                case 'changed':
                case 'missing':
                case 'failed':
                case 'interrupted':
                    throw new RuntimeException("Migration {$entry['id']} is {$entry['state']}. Resolve it before proceeding.");
                case 'applied':
                    $latest = $entry['id'];
                    break;
            }
        }
        foreach ($migrations as $id => $migration) {
            if ($id < $latest && ($records[$id]['state'] ?? null) !== 'applied') {
                throw new RuntimeException("Migration $id precedes an applied migration. Add new migrations in order.");
            }
        }
    }

    private function describe(array $migrations, array $records): array
    {
        $ids = array_unique([...array_keys($migrations), ...array_keys($records)]);
        sort($ids, SORT_STRING);
        $status = [];
        foreach ($ids as $id) {
            $migration = $migrations[$id] ?? null;
            $record = $records[$id] ?? null;
            $state = match (true) {
                $migration === null => 'missing',
                $record !== null && !hash_equals($record['checksum'], $migration['checksum']) => 'changed',
                isset($migration['error']) => 'invalid',
                $record === null => 'pending',
                $record['state'] === 'applying' => 'interrupted',
                $record['state'] === 'reverted' => 'pending',
                default => $record['state'],
            };
            $status[] = [
                'id' => $id, 'checksum' => $migration['checksum'] ?? null, 'applied_checksum' => $record['checksum'] ?? null,
                'state' => $state, 'batch' => $record === null ? null : (int) $record['batch'],
                'safety' => $migration['safety'] ?? null, 'direction' => $record['direction'] ?? null,
                'error' => $migration['error'] ?? null,
            ];
        }
        return $status;
    }

    private function apply(array $migration, string $direction, int $batch, bool $exists, ?int $stateBatch = null): void
    {
        $journal = $this->driver === 'mysql';
        if ($journal) {
            $this->transition($migration, 'applying', $batch, $direction, $exists, 'started', $stateBatch);
            $exists = true;
        }
        try {
            foreach ($migration[$direction] as $operation) {
                $this->pdo->exec($operation['sql']);
            }
            $state = $direction === 'up' ? 'applied' : 'reverted';
            $this->transition($migration, $state, $batch, $direction, $exists, $state, $stateBatch);
        } catch (Throwable $error) {
            if ($journal) {
                try {
                    $this->transition($migration, 'failed', $batch, $direction, true, 'failed', $stateBatch);
                } catch (Throwable) {
                    // The durable applying marker still prevents an implicit retry.
                }
            }
            throw new RuntimeException("Migration {$migration['id']} failed during $direction.", 0, $error);
        }
    }

    private function transition(
        array $migration,
        string $state,
        int $batch,
        string $direction,
        bool $exists,
        string $event,
        ?int $stateBatch = null,
    ): void
    {
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $update = $exists
            ? "UPDATE {$this->ledger} SET checksum = ?, batch = ?, state = ?, direction = ?, changed_at = ? WHERE id = ?"
            : "INSERT INTO {$this->ledger} (checksum, batch, state, direction, changed_at, id) VALUES (?, ?, ?, ?, ?, ?)";
        if ($this->driver === 'mysql') {
            $this->pdo->beginTransaction();
        }
        try {
            $statement = $this->execute($update, [$migration['checksum'], $stateBatch ?? $batch, $state, $direction, $timestamp, $migration['id']]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('Could not record the migration state transition.');
            }
            $sequence = (int) $this->pdo->query("SELECT COALESCE(MAX(sequence_no), 0) FROM {$this->events}")->fetchColumn() + 1;
            $this->execute("INSERT INTO {$this->events} (sequence_no, id, checksum, batch, state, occurred_at)
                VALUES (?, ?, ?, ?, ?, ?)", [$sequence, $migration['id'], $migration['checksum'], $batch, $event, $timestamp]);
            if ($this->driver === 'mysql') {
                $this->pdo->commit();
            }
        } catch (Throwable $error) {
            if ($this->driver === 'mysql' && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    private function withLock(callable $callback, bool $initialize = true): mixed
    {
        if ($this->pdo->inTransaction()) {
            throw new RuntimeException('Migrations require a connection without an active transaction.');
        }
        if ($this->driver === 'sqlite') {
            $this->pdo->exec($initialize ? 'BEGIN IMMEDIATE' : 'BEGIN');
            try {
                if ($initialize) {
                    $this->initialize();
                }
                $result = $callback();
                $this->pdo->exec('COMMIT');
                return $result;
            } catch (Throwable $error) {
                $this->pdo->exec('ROLLBACK');
                throw $error;
            }
        }

        $release = $this->driver === 'mysql' ? $this->lockMysql() : $this->lockPostgres();
        try {
            if ($this->driver === 'pgsql') {
                $this->pdo->beginTransaction();
            }
            try {
                if ($initialize) {
                    $this->initialize();
                }
                $result = $callback();
                if ($this->driver === 'pgsql') {
                    $this->pdo->commit();
                }
                return $result;
            } catch (Throwable $error) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $error;
            }
        } finally {
            $release();
        }
    }

    private function lockMysql(): callable
    {
        $database = (string) $this->pdo->query('SELECT DATABASE()')->fetchColumn();
        $name = 'litephp_' . substr(hash('sha256', $database . ':' . $this->key), 0, 48);
        if ((int) $this->execute('SELECT GET_LOCK(?, 0)', [$name])->fetchColumn() !== 1) {
            throw new RuntimeException('Another database migration is running.');
        }
        return fn () => $this->execute('SELECT RELEASE_LOCK(?)', [$name]);
    }

    private function lockPostgres(): callable
    {
        $schema = (string) $this->pdo->query('SELECT current_schema()')->fetchColumn();
        $hash = hash('sha256', $schema . ':' . $this->key, true);
        $lock = array_values(array_map(
            static fn (int $value): int => $value >= 0x80000000 ? $value - 0x100000000 : $value,
            unpack('N2', $hash),
        ));
        if ((int) $this->execute(
            'SELECT CASE WHEN pg_try_advisory_lock(CAST(? AS integer), CAST(? AS integer)) THEN 1 ELSE 0 END',
            $lock,
        )->fetchColumn() !== 1) {
            throw new RuntimeException('Another database migration is running.');
        }
        return fn () => $this->execute('SELECT pg_advisory_unlock(CAST(? AS integer), CAST(? AS integer))', $lock);
    }

    private function hasMetadata(): bool
    {
        $query = match ($this->driver) {
            'sqlite' => "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name IN (?, ?)",
            'pgsql' => "SELECT COUNT(*) FROM information_schema.tables WHERE table_type = 'BASE TABLE'
                AND table_schema = current_schema() AND table_name IN (?, ?)",
            'mysql' => "SELECT COUNT(*) FROM information_schema.tables WHERE table_type = 'BASE TABLE'
                AND table_schema = DATABASE() AND table_name IN (?, ?)",
        };
        $count = (int) $this->execute($query, [$this->ledger, $this->events])->fetchColumn();
        if ($count === 1) {
            throw new RuntimeException('Migration metadata is incomplete. Restore the migration state tables before proceeding.');
        }
        return $count === 2;
    }

    private function initialize(): void
    {
        if ($this->hasMetadata()) {
            return;
        }
        $engine = $this->driver === 'mysql' ? ' ENGINE=InnoDB' : '';
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS {$this->ledger} (
            id VARCHAR(121) PRIMARY KEY, checksum VARCHAR(64) NOT NULL, batch INTEGER NOT NULL,
            state VARCHAR(16) NOT NULL, direction VARCHAR(4) NOT NULL, changed_at VARCHAR(24) NOT NULL
        )$engine");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS {$this->events} (
            sequence_no INTEGER PRIMARY KEY, id VARCHAR(121) NOT NULL, checksum VARCHAR(64) NOT NULL, batch INTEGER NOT NULL,
            state VARCHAR(24) NOT NULL, occurred_at VARCHAR(24) NOT NULL
        )$engine");
    }

    private function records(): array
    {
        $records = [];
        $rows = $this->pdo->query("SELECT id, checksum, batch, state, direction FROM {$this->ledger} ORDER BY id");
        foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $records[$row['id']] = $row;
        }
        return $records;
    }

    private function nextBatch(): int
    {
        return (int) $this->pdo->query("SELECT COALESCE(MAX(batch), 0) FROM {$this->events}")->fetchColumn() + 1;
    }

    private function execute(string $sql, array $parameters): \PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return $statement;
    }
}
