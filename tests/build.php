<?php

declare(strict_types=1);

$repo = dirname(__DIR__);
require $repo . '/cli/BuildPath.php';

function buildAssert(bool $condition, string $description): void
{
    if (!$condition) {
        throw new RuntimeException($description);
    }
}

function buildCommand(string $root, array $arguments, bool $expectSuccess = true): string
{
    $process = proc_open([PHP_BINARY, 'lite', ...$arguments],
        [STDIN, ['pipe', 'w'], ['redirect', 1]], $pipes, $root);
    if (!is_resource($process)) {
        throw new RuntimeException('Could not open build command.');
    }
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $status = proc_close($process);
    buildAssert(($status === 0) === $expectSuccess, implode(' ', $arguments) . " failed expectations:\n" . $output);
    return $output;
}

function jsonFile(string $path): array
{
    return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
}

function cloneBuildFixture(string $repo, string $fixture): void
{
    $files = ['.liteignore', 'AGENTS.md', 'CLAUDE.md', 'ASSETS.json', 'bootstrap.php', 'lite', 'README.md', 'README.th.md',
        'CHANGELOG.md', 'CHANGELOG.th.md', 'nginx.conf.example'];
    foreach ($files as $file) {
        copy("$repo/$file", "$fixture/$file");
    }
    foreach (['app', 'cli', 'config', 'core', 'routes', 'resources', 'public', 'database', 'deployment',
        'licenses', 'docs', '.ai', '.github', 'skills', 'tests', 'tools'] as $prefix) {
        $root = "$repo/$prefix";
        if (!is_dir($root)) {
            continue;
        }
        $entries = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $entry): bool => !$entry->isLink()
                && !in_array($entry->getFilename(), ['node_modules', 'actual', 'snapshots', 'context'], true),
        );
        foreach (new RecursiveIteratorIterator($entries) as $file) {
            $destination = $fixture . substr($file->getPathname(), strlen($repo));
            if (!is_dir(dirname($destination))) {
                mkdir(dirname($destination), 0755, true);
            }
            copy($file->getPathname(), $destination);
        }
    }
    mkdir("$fixture/storage");
    touch("$fixture/storage/.gitkeep");
}

$fixture = realpath(sys_get_temp_dir()) . '/litephp-build-test-' . bin2hex(random_bytes(8));
mkdir($fixture, 0700);
try {
    cloneBuildFixture($repo, $fixture);
    file_put_contents("$fixture/.env", 'synthetic private deployment marker');
    file_put_contents("$fixture/storage/private.txt", 'synthetic persistent marker');
    file_put_contents("$fixture/app/OptionalInfo.php", "<?php\nreturn 'optional data fixture';\n");
    file_put_contents("$fixture/.liteignore", "app/OptionalInfo.php\n");
    mkdir("$fixture/tools/frontend/node_modules");
    touch("$fixture/tools/frontend/node_modules/dependency");

    buildCommand($fixture, ['assets:check']);
    buildAssert(str_contains(buildCommand($fixture, ['build', '--dry-run']), 'Dry run'), 'Dry run output missing.');
    buildAssert(!file_exists("$fixture/dist"), 'Dry run created dist.');
    buildCommand($fixture, ['build', '--output=storage/bad'], false);
    buildCommand($fixture, ['build', '--output=dist/../escape'], false);
    symlink($fixture . '/storage', "$fixture/link");
    buildCommand($fixture, ['build', '--output=link/bad'], false);
    buildCommand($fixture, ['build', '--version=1.02.0'], false);
    buildCommand($fixture, ['build', '--bump=patch', '--version=1.2.3'], false);

    buildCommand($fixture, ['build', '--zip', '--version=4.2.1']);
    $first = "$fixture/dist/litephp";
    $firstManifest = jsonFile("$first/RELEASE.json");
    $firstAssets = jsonFile("$first/ASSETS.json")['assets'];
    buildAssert($firstManifest['profile'] === 'portable' && $firstManifest['application_version'] === '4.2.1', 'Portable defaults or version differ.');
    buildAssert(is_file("$first/.htaccess") && is_file("$first/index.php"), 'Portable root files missing.');
    buildAssert(file_get_contents("$first/public/.htaccess") === file_get_contents("$fixture/deployment/portable/public.htaccess"),
        'Portable package did not use the private public-directory guard.');
    foreach (['.env', 'storage/private.txt', 'tools', 'tests', '.ai', 'skills', 'app/OptionalInfo.php', 'dist', 'cli/BuildAssets.php'] as $file) {
        buildAssert(!file_exists("$first/$file"), "Development or private file packaged: $file.");
    }
    $css = file_get_contents("$first/public/assets/" . $firstAssets['app.css']);
    buildAssert(str_contains($css, $firstAssets['inter.woff2']) && str_contains($css, $firstAssets['noto-sans-thai.woff2']),
        'Bundled stylesheet did not use versioned font names.');
    buildCommand($fixture, ['release:verify']);
    if (class_exists(ZipArchive::class)) {
        buildCommand($fixture, ['release:verify', 'dist/litephp-release.zip']);
    }
    buildCommand($fixture, ['build'], false);
    buildAssert(count(jsonFile("$fixture/dist/.build-history.json")) === 1, 'Failed duplicate build rewrote history.');

    $assetFile = "$fixture/public/assets/app.js";
    $assetInventory = jsonFile("$fixture/ASSETS.json");
    file_put_contents($assetFile, "\n/* benign build test update */\n", FILE_APPEND);
    buildAssert(str_contains(buildCommand($fixture, ['assets:check'], false), 'app.js'), 'Changed asset was not detected.');
    buildCommand($fixture, ['build', '--output=dist/failed'], false);
    buildAssert(!file_exists("$fixture/dist/failed"), 'Failed build published output.');
    $assetInventory['files']['public/assets/app.js'] = hash_file('sha256', $assetFile);
    file_put_contents("$fixture/ASSETS.json", json_encode($assetInventory, JSON_THROW_ON_ERROR));

    $source = "$fixture/resources/views/home.php";
    $originalSource = file_get_contents($source);
    file_put_contents($source, "\n<?php /* synthetic stale CSS input */ ?>\n", FILE_APPEND);
    buildAssert(str_contains(buildCommand($fixture, ['assets:check'], false), 'resources/views/home.php'), 'Stale input was not detected.');
    file_put_contents($source, $originalSource);
    file_put_contents("$fixture/app/CredentialFixture.php", "<?php\nreturn ['password' => 'synthetic-marker-for-tests'];\n");
    buildAssert(str_contains(buildCommand($fixture, ['build', '--output=dist/leak'], false), 'Possible hard-coded credential'),
        'Credential scanner did not reject synthetic fixture.');
    unlink("$fixture/app/CredentialFixture.php");
    buildAssert(count(jsonFile("$fixture/dist/.build-history.json")) === 1, 'Failed checks modified build history.');

    buildCommand($fixture, ['build', '--profile=standard', '--output=dist/next', '--bump=patch']);
    $next = "$fixture/dist/next";
    $nextManifest = jsonFile("$next/RELEASE.json");
    $nextAssets = jsonFile("$next/ASSETS.json")['assets'];
    buildAssert($nextManifest['profile'] === 'standard' && $nextManifest['application_version'] === '4.2.2', 'Standard profile or semantic bump differs.');
    buildAssert(!file_exists("$next/index.php") && $nextManifest['id'] !== $firstManifest['id'], 'Standard profile or release identity differs.');
    buildAssert($nextAssets['app.css'] === $firstAssets['app.css'] && $nextAssets['app.js'] !== $firstAssets['app.js'],
        'Asset hashing invalidated unchanged content or missed changed content.');
    buildAssert(is_file("$next/public/assets/" . $firstAssets['app.js']), 'Previous versioned asset not retained.');
    buildAssert(file_get_contents("$fixture/storage/private.txt") === 'synthetic persistent marker', 'Build modified persistent data.');
    buildAssert(str_contains(buildCommand($fixture, ['version']), '4.2.2'), 'Version command did not reflect successful release.');
    buildAssert(str_contains(buildCommand($fixture, ['version:history']), '4.2.1'), 'Build history missing prior release.');
    buildCommand($fixture, ['build', '--profile=standard', '--output=dist/repeat']);
    $repeatManifest = jsonFile("$fixture/dist/repeat/RELEASE.json");
    buildAssert($repeatManifest['application_version'] === '4.2.2' && $repeatManifest['files'] === $nextManifest['files'],
        'Unchanged rebuild changed semantic version or payload checksums.');
    file_put_contents("$next/bootstrap.php", "\n", FILE_APPEND);
    buildCommand($fixture, ['release:verify', 'dist/next'], false);
    echo "Build regression checks passed.\n";
} finally {
    \LitePHP\Cli\BuildPath::removeTree($fixture);
}
