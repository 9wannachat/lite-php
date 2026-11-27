<?php

declare(strict_types=1);

namespace LitePHP\Release;

use Closure;
use LitePHP\Database\Database;
use LitePHP\Database\Migration\Migrator;
use LitePHP\Http\Request;
use LitePHP\Http\Response;
use LitePHP\Middleware\Middleware;
use RuntimeException;
use Throwable;

final class UpgradeManager implements Middleware
{
    public function __construct(
        private readonly string $root,
        private readonly array $config,
        private readonly Closure $database,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        if ($this->config['maintenance']) {
            return $this->unavailable();
        }
        try {
            $release = $this->candidate();
            if ($release !== null && !$this->ensure($release)) {
                return $this->unavailable();
            }
        } catch (Throwable $error) {
            error_log('LitePHP release validation failed: ' . get_class($error));
            return $this->unavailable();
        }
        return $next($request);
    }

    public function cacheNamespace(): string
    {
        return $this->candidate()['digest'] ?? 'direct';
    }

    private function candidate(): ?array
    {
        $manifest = Manifest::read($this->root);
        if ($manifest !== null) {
            return $manifest;
        }
        $id = $this->config['direct_id'];
        if ($id === null) {
            if (($this->record($this->stateDirectory() . '/installed.json')['source'] ?? null) === 'package') {
                throw new RuntimeException('The installed release manifest is missing.');
            }
            return null;
        }
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,127}$/D', $id)
            || !Manifest::validVersion($this->config['application_version'])) {
            throw new RuntimeException('Invalid direct release identity or application version.');
        }
        $data = ['id' => $id, 'application_version' => $this->config['application_version'],
            'framework_version' => $this->config['framework_version']];
        return ['data' => $data, 'digest' => hash('sha256', json_encode($data, JSON_THROW_ON_ERROR))];
    }

    private function ensure(array $release): bool
    {
        $directory = $this->stateDirectory();
        $installedFile = $directory . '/installed.json';
        $failureFile = $directory . '/failed.json';
        $digest = $release['digest'];
        if (($this->record($installedFile)['digest'] ?? null) === $digest) {
            return true;
        }

        if ($this->blocked($failureFile, $digest)) {
            return false;
        }
        if ((!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory))
            || is_link($directory) || !is_writable($directory) || is_link($directory . '/upgrade.lock')) {
            throw new RuntimeException('Release state storage is unavailable.');
        }
        $lock = fopen($directory . '/upgrade.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Cannot open release lock.');
        }
        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                return false;
            }
            if (($this->candidate()['digest'] ?? null) !== $digest) {
                return false;
            }
            $installed = $this->record($installedFile);
            if (($installed['digest'] ?? null) === $digest) {
                return true;
            }
            if ($this->blocked($failureFile, $digest)) {
                return false;
            }

            try {
                $data = $release['data'];
                if ($data['framework_version'] !== $this->config['framework_version']) {
                    throw new RuntimeException('Release PHP code and framework manifest versions differ.');
                }
                if (isset($data['files'])) {
                    Manifest::verifyFiles($this->root, $data['files']);
                }
                $retired = $installed['retired'] ?? [];
                if (!is_array($retired)) {
                    throw new RuntimeException('Invalid release history.');
                }
                $rollback = ($this->config['rollback_id'] ?? null) === $data['id'];
                if (!$rollback && (in_array($digest, $retired, true)
                    || (isset($installed['application_version']) && Manifest::compareVersions(
                        $data['application_version'], $installed['application_version'],
                    ) < 0))) {
                    throw new RuntimeException('Release rollback requires explicit operator selection.');
                }
                $migrationManaged = $this->migrate(($installed['migration_managed'] ?? false) === true);
                $previous = $installed['digest'] ?? null;
                $retired = array_values(array_diff(array_unique([...$retired, ...($previous === null ? [] : [$previous])]), [$digest]));
                $this->write($installedFile, [
                    'id' => $data['id'],
                    'digest' => $digest,
                    'application_version' => $data['application_version'],
                    'framework_version' => $data['framework_version'],
                    'installed_at' => gmdate('c'),
                    'source' => isset($data['files']) ? 'package' : 'direct',
                    'retired' => $retired,
                    'previous_id' => $installed['id'] ?? null,
                    'cache_namespace' => $digest,
                    'migration_managed' => $migrationManaged,
                ]);
                return true;
            } catch (Throwable $error) {
                $this->write($failureFile, ['id' => $release['data']['id'], 'digest' => $digest,
                    'retry' => $this->retry(), 'failed_at' => gmdate('c')]);
                error_log('LitePHP upgrade blocked: ' . get_class($error));
                return false;
            }
        } finally {
            fclose($lock);
        }
    }

    private function migrate(bool $previouslyManaged): bool
    {
        $mode = $this->config['mode'];
        if (!in_array($mode, ['manual', 'safe-auto', 'auto', 'disabled'], true)) {
            throw new RuntimeException('Invalid migration mode.');
        }
        $directory = $this->root . '/database/migrations';
        $managed = $previouslyManaged || $this->config['connection'] !== null || is_link($directory)
            || (glob($directory . '/*.json') ?: []) !== [];
        if ($mode === 'disabled' || !$managed) {
            return $managed;
        }

        /** @var Database $database */
        $database = ($this->database)();
        $scope = $this->config['migration_scope'] ?? $this->config['application_id'] ?? 'litephp';
        $migrator = new Migrator($database->connection($this->config['connection']), $directory, $scope);
        if ($mode !== 'manual') {
            $migrator->migrate($mode, self::approvals($this->config), $this->config['recovery_plan']);
        }
        foreach ($migrator->status() as $migration) {
            if ($migration['state'] !== 'applied') {
                throw new RuntimeException("Migration {$migration['id']} requires operator action.");
            }
        }
        return true;
    }

    public static function approvals(array $config): array
    {
        $file = $config['approvals_file'] ?? null;
        if ($file === null) {
            return $config['approved'];
        }
        if (!str_starts_with($file, '/') || !is_file($file) || !is_readable($file)) {
            throw new RuntimeException('Migration approvals must be a readable private absolute file.');
        }
        $content = file_get_contents($file);
        $data = $content === false ? null : json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException('Invalid migration approvals.');
        }
        foreach ($data as $id => $checksum) {
            if (!is_string($id) || !is_string($checksum) || !preg_match('/^[a-f0-9]{64}$/D', $checksum)) {
                throw new RuntimeException('Invalid migration approval entry.');
            }
        }
        return $data;
    }

    private function stateDirectory(): string
    {
        $storage = $this->config['storage'];
        if (!str_starts_with($storage, '/') || is_link($storage . '/.litephp')) {
            throw new RuntimeException('Set an absolute private storage path.');
        }
        return $storage . '/.litephp';
    }

    private function blocked(string $path, string $digest): bool
    {
        $failure = $this->record($path);
        return ($failure['digest'] ?? null) === $digest && ($failure['retry'] ?? null) === $this->retry();
    }

    private function retry(): string
    {
        return hash('sha256', $this->config['retry']);
    }

    private function record(string $path): array
    {
        if (is_link($path)) {
            throw new RuntimeException('Invalid release state file.');
        }
        if (!is_file($path)) {
            return [];
        }
        $content = file_get_contents($path);
        $data = $content === false ? null : json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException('Invalid release state file.');
        }
        return $data;
    }

    private function write(string $path, array $record): void
    {
        $temp = tempnam(dirname($path), '.record-');
        if ($temp === false) {
            throw new RuntimeException('Cannot create release state file.');
        }
        try {
            $data = json_encode($record, JSON_THROW_ON_ERROR) . "\n";
            if (file_put_contents($temp, $data) !== strlen($data) || !rename($temp, $path)) {
                throw new RuntimeException('Cannot publish release state.');
            }
        } finally {
            if (is_file($temp)) {
                unlink($temp);
            }
        }
    }

    private function unavailable(): Response
    {
        return Response::html('Service Unavailable', 503)
            ->withHeader('Cache-Control', 'private, no-store')
            ->withHeader('Retry-After', '60');
    }
}
