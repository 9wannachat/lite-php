<?php

declare(strict_types=1);

namespace LitePHP\Cli;

use RuntimeException;
use Throwable;
use ZipArchive;

final class ReleaseBuilder
{
    private readonly string $historyFile;

    public function __construct(private readonly string $root, private readonly BuildAssets $assets)
    {
        $this->historyFile = $root . '/dist/.build-history.json';
    }

    public function build(array $options, ?string $legacyZip = null): void
    {
        $profile = $options['profile'] ?? 'portable';
        if (!in_array($profile, ['portable', 'standard'], true) || (isset($options['version']) && isset($options['bump']))) {
            throw new RuntimeException('Choose a portable or standard profile and at most one of --version and --bump.');
        }
        $dryRun = isset($options['dry-run']);
        $output = $legacyZip === null
            ? BuildPath::output($this->root, $options['output'] ?? "$this->root/dist/litephp") : null;
        $zip = $legacyZip ?? ($output === "$this->root/dist/litephp" ? "$this->root/dist/litephp-release.zip" : $output . '-release.zip');
        if ($legacyZip !== null || isset($options['zip'])) {
            $zip = BuildPath::output($this->root, $zip);
        } else {
            $zip = null;
        }
        if ($zip !== null && !class_exists(ZipArchive::class)) {
            $message = 'Missing PHP Zip extension. The production directory can be deployed without ZIP.';
            if ($legacyZip !== null) {
                throw new RuntimeException($message);
            }
            fwrite(STDERR, $message . "\n");
            $zip = null;
        }

        $config = require $this->root . '/config/release.php';
        $history = $this->history();
        $declaredVersion = $this->applicationVersion($config, $options, $history);
        if ($dryRun) {
            $plan = (new ReleaseFiles($this->root))->plan($profile, $this->assets->check());
            foreach ($plan as $source) {
                ReleaseFiles::checkContents($source, $this->readSource($source));
            }
            echo "Dry run · $profile · application $declaredVersion\n";
            echo count($plan), " approved source files\nDirectory: ", $output ?? '(ZIP only)', "\n";
            echo 'ZIP: ', $zip ?? '(none)', "\n";
            if (isset($options['assets'])) {
                echo "Frontend rebuild and quality checks will run during the actual build.\n";
            }
            return;
        }

        BuildPath::directory($this->root . '/dist');
        $lockFile = $this->root . '/dist/.build.lock';
        if (is_link($lockFile) || (($lock = fopen($lockFile, 'c')) === false)) {
            throw new RuntimeException('Cannot open the build history lock.');
        }
        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException('Another build is already running. Retry after it completes.');
            }
            $history = $this->history();
            $application = $this->applicationVersion($config, $options, $history);
            if ($output !== null) {
                BuildPath::output($this->root, $output);
            }
            if ($zip !== null) {
                BuildPath::output($this->root, $zip);
            }
            if (isset($options['assets'])) {
                $this->assets->build();
            }
            $assetManifest = $this->assets->check();
            $plan = (new ReleaseFiles($this->root))->plan($profile, $assetManifest);
            $this->qualityChecks();

            $destination = $output ?? $zip;
            $parent = dirname($destination);
            BuildPath::directory($parent);
            $stage = $parent . '/.litephp-stage-' . bin2hex(random_bytes(12));
            if (!mkdir($stage, 0755)) {
                throw new RuntimeException('Cannot create clean production staging directory.');
            }
            try {
                $manifest = $this->stage($stage, $profile, $config['framework_version'], $application, $plan,
                    $assetManifest, $history);
                ReleaseVerifier::verify($stage, strict: true);
                $this->checkStage($stage, $manifest);
                $this->publish($stage, $output, $zip, $manifest, $history, $config['application_version']);
            } finally {
                if (is_dir($stage)) {
                    BuildPath::removeTree($stage);
                }
            }
            echo 'Release ', $manifest['id'], ' · application ', $manifest['application_version'], "\n";
            if ($output !== null) {
                echo "Directory: $output\n";
            }
            if ($zip !== null) {
                echo "ZIP: $zip\nSHA-256: ", hash_file('sha256', $zip), "\n";
            }
        } finally {
            fclose($lock);
        }
    }

    public function history(): array
    {
        if (is_link(dirname($this->historyFile)) || is_link($this->historyFile)) {
            throw new RuntimeException('Build history cannot be a symbolic link.');
        }
        if (!is_file($this->historyFile)) {
            return [];
        }
        $history = BuildAssets::read($this->historyFile);
        if (!array_is_list($history)) {
            throw new RuntimeException('Invalid build history.');
        }

        return $history;
    }

    private function applicationVersion(array $config, array $options, array $history): string
    {
        $configured = $config['application_version'];
        $last = $history === [] ? [] : $history[array_key_last($history)];
        $application = $options['version'] ?? (($last['configured_version'] ?? null) === $configured
            ? $last['application_version'] : $configured);
        if (isset($options['bump'])) {
            $application = BuildVersion::bump($application, $options['bump']);
        }
        if (!BuildVersion::valid($application) || !BuildVersion::valid($config['framework_version'])) {
            throw new RuntimeException('Use a valid semantic framework and application version.');
        }

        return $application;
    }

    private function qualityChecks(): void
    {
        foreach (['tests/run.php', 'tests/ai/validate.php', 'tests/ai/regression.php'] as $file) {
            BuildProcess::run([PHP_BINARY, $file], $this->root);
        }
    }

    private function readSource(string $file): string
    {
        $path = "$this->root/$file";
        if (realpath($path) !== $path || !is_file($path) || ($contents = file_get_contents($path)) === false) {
            throw new RuntimeException("Cannot safely read build source: $file.");
        }

        return $contents;
    }

    private function stage(string $stage, string $profile, string $framework, string $application, array $plan,
        array $assetManifest, array $history): array
    {
        $files = [];
        $assets = [];
        $assetFiles = [];
        $this->stageAssets($stage, $plan, $assets, $files);
        foreach ($plan as $target => $source) {
            if ($target === 'ASSETS.json' || str_starts_with($target, 'public/assets/')) {
                continue;
            }
            $contents = $this->readSource($source);
            ReleaseFiles::checkContents($target, $contents);
            if (isset($assetManifest['files'][$target])) {
                $assetFiles[$target] = hash('sha256', $contents);
                if (!hash_equals($assetManifest['files'][$target], $assetFiles[$target])) {
                    throw new RuntimeException("Bundled asset notice changed during build: $target.");
                }
            }
            $files[$target] = $this->write($stage, $target, $contents);
        }
        foreach ($assets as $asset) {
            $path = 'public/assets/' . $asset;
            $assetFiles[$path] = $files[$path];
        }
        ksort($assets, SORT_STRING);
        ksort($assetFiles, SORT_STRING);
        $files['ASSETS.json'] = $this->write($stage, 'ASSETS.json', BuildAssets::encode([
            'versions' => $assetManifest['versions'],
            'files' => $assetFiles,
            'assets' => $assets,
        ]));
        $this->retainAssets($stage, $files, $history);
        ksort($files, SORT_STRING);
        $manifest = [
            'schema' => 1,
            'id' => bin2hex(random_bytes(16)),
            'framework_version' => $framework,
            'application_version' => $application,
            'built_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'profile' => $profile,
            'files' => $files,
        ];
        $this->write($stage, 'RELEASE.json', BuildAssets::encode($manifest));

        return $manifest;
    }

    private function stageAssets(string $stage, array $plan, array &$assets, array &$files): void
    {
        $names = array_filter(array_keys($plan), static fn (string $name): bool => str_starts_with($name, 'public/assets/'));
        usort($names, static fn (string $left, string $right): int =>
            (int) str_ends_with($left, '.css') <=> (int) str_ends_with($right, '.css') ?: strcmp($left, $right));
        foreach ($names as $target) {
            $name = basename($target);
            $contents = $this->readSource($plan[$target]);
            ReleaseFiles::checkContents($target, $contents);
            if (str_ends_with($name, '.css')) {
                $contents = preg_replace_callback('~url\((["\x27]?)(?:\./)?([a-z0-9-]+\.(?:woff2|svg))\1\)~',
                    static fn (array $match): string => isset($assets[$match[2]])
                        ? 'url(./' . $assets[$match[2]] . ')' : $match[0], $contents);
            }
            $hash = substr(hash('sha256', $contents), 0, 16);
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $versioned = pathinfo($name, PATHINFO_FILENAME) . ".$hash.$extension";
            $assets[$name] = $versioned;
            $files['public/assets/' . $versioned] = $this->write($stage, 'public/assets/' . $versioned, $contents);
        }
    }

    private function retainAssets(string $stage, array &$files, array $history): void
    {
        foreach (array_reverse(array_slice($history, -2)) as $release) {
            $previous = $release['directory'] ?? null;
            if (!is_string($previous) || !is_dir($previous) || realpath($previous) !== $previous) {
                continue;
            }
            try {
                $manifest = ReleaseVerifier::verify($previous, strict: true);
                if ($manifest['id'] !== ($release['id'] ?? null)) {
                    continue;
                }
                $assets = BuildAssets::read($previous . '/ASSETS.json');
            } catch (Throwable) {
                fwrite(STDERR, "Previous output failed verification. Skipping retained files from $previous.\n");
                continue;
            }
            foreach ($assets['assets'] as $name) {
                $path = 'public/assets/' . $name;
                $file = "$previous/$path";
                if (isset($files[$path]) || realpath($file) !== $file
                    || ($contents = file_get_contents($file)) === false
                    || !hash_equals($manifest['files'][$path], hash('sha256', $contents))) {
                    continue;
                }
                $files[$path] = $this->write($stage, $path, $contents);
            }
        }
    }

    private function write(string $stage, string $name, string $contents): string
    {
        BuildPath::write("$stage/$name", $contents);
        return hash('sha256', $contents);
    }

    private function checkStage(string $stage, array $manifest): void
    {
        foreach (array_keys($manifest['files']) as $file) {
            if (str_ends_with($file, '.php') || $file === 'lite') {
                BuildProcess::run([PHP_BINARY, '-l', $file], $stage);
            }
        }
        $state = dirname($stage) . '/.litephp-verification-' . bin2hex(random_bytes(12));
        BuildPath::directory($state);
        try {
            $environment = getenv();
            foreach (['LITEPHP_HOSTS' => 'localhost', 'LITEPHP_STORAGE_PATH' => $state,
                'LITEPHP_MIGRATION_MODE' => 'disabled', 'LITEPHP_MAINTENANCE' => '0', 'LITEPHP_DEBUG' => '0',
                'LITEPHP_BASE_PATH' => '', 'LITEPHP_EXAMPLE_NOTES' => '0', 'LITEPHP_UI_GALLERY' => '0'] as $key => $value) {
                $environment[$key] = $value;
            }
            $smoke = <<<'PHP'
$app = require 'bootstrap.php';
$response = $app->handle(new LitePHP\Http\Request('GET', '/', headers: ['host' => 'localhost']));
if ($response->status !== 200) {
    fwrite(STDERR, "Staged application did not return HTTP 200.\n");
    exit(1);
}
fwrite(STDOUT, "Staged application returned HTTP 200.\n");
PHP;
            BuildProcess::run([PHP_BINARY, '-r', $smoke], $stage, $environment);
        } finally {
            BuildPath::removeTree($state);
        }
    }

    private function publish(string $stage, ?string $output, ?string $zip, array $manifest, array $history, string $configuredVersion): void
    {
        $temporaryZip = null;
        $directoryPublished = false;
        $zipPublished = false;
        try {
            if ($zip !== null) {
                $temporaryZip = $this->zip($stage, dirname($zip), $manifest);
                ReleaseVerifier::verify($temporaryZip, strict: true);
            }
            if ($output !== null) {
                if (file_exists($output) || is_link($output) || !rename($stage, $output)) {
                    throw new RuntimeException('Could not publish the new production directory.');
                }
                $directoryPublished = true;
            }
            if ($zip !== null) {
                if (!link($temporaryZip, $zip)) {
                    throw new RuntimeException('Could not publish the ZIP. Existing files are preserved.');
                }
                $zipPublished = true;
            }
            unset($manifest['files']);
            $history[] = $manifest + ['directory' => $output, 'zip' => $zip, 'configured_version' => $configuredVersion];
            $temporaryHistory = $this->historyFile . '.' . bin2hex(random_bytes(8));
            try {
                BuildPath::write($temporaryHistory, BuildAssets::encode($history));
                if (is_link($this->historyFile) || !rename($temporaryHistory, $this->historyFile)) {
                    throw new RuntimeException('Could not record the successful build.');
                }
            } finally {
                if (is_file($temporaryHistory)) {
                    unlink($temporaryHistory);
                }
            }
        } catch (Throwable $error) {
            if ($zipPublished) {
                unlink($zip);
            }
            if ($directoryPublished) {
                rename($output, $stage);
            }
            throw $error;
        } finally {
            if ($temporaryZip !== null && is_file($temporaryZip)) {
                unlink($temporaryZip);
            }
        }
    }

    private function zip(string $stage, string $parent, array $manifest): string
    {
        $temp = tempnam($parent, '.litephp-zip-');
        if ($temp === false) {
            throw new RuntimeException('Cannot allocate temporary ZIP.');
        }
        try {
            $zip = new ZipArchive();
            if ($zip->open($temp, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Cannot open temporary ZIP.');
            }
            foreach ([...array_keys($manifest['files']), 'RELEASE.json'] as $file) {
                if (!$zip->addFile("$stage/$file", $file) || !$zip->setMtimeName($file, 946684800)) {
                    throw new RuntimeException("Cannot package $file.");
                }
            }
            if (!$zip->close()) {
                throw new RuntimeException('Cannot close temporary ZIP.');
            }

            return $temp;
        } catch (Throwable $error) {
            unlink($temp);
            throw $error;
        }
    }
}
