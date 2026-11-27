# Build and package LitePHP

[ภาษาไทย](th/build.md)

You can deploy the source application with the included precompiled assets or build a smaller, verified production directory. Configure the web server before putting a portable build under an existing web root. See [deployment](deployment.md).

## Build commands

    php lite assets:check
    php lite build --dry-run
    php lite build
    php lite build --profile=standard --output=dist/standard
    php lite build --zip --output=dist/packaged
    php lite release:verify dist/packaged
    php lite release:verify dist/packaged-release.zip
    php lite version
    php lite version:history

Directory output defaults to dist/litephp and the portable profile. The default ZIP path is dist/litephp-release.zip. With a custom directory name, the optional ZIP is its sibling named DIRECTORY-release.zip. If PHP Zip is disabled, the directory is still produced. ZIP packaging and verification require PHP Zip only on the build workstation.

Choose a fresh destination for each build. Inside the project, custom outputs must be below dist. An explicit external directory is supported if its path has no symbolic links or traversal components. Build never replaces existing outputs. The default verify command uses the latest build output recorded locally. Pass a directory or ZIP explicitly to verify another release. The older php tools/release/build.php [output.zip] still produces a standard ZIP.

The build runs the PHP suites, verifies source and bundled asset checksums, stages allowlisted files, reports common credential indicators, lints staged PHP, and boots a smoke request against isolated temporary state. The build workstation needs PHP 8.2+, proc_open, and the PHP extensions for the test suite. Production needs the normal app runtime only. Use .liteignore for additional repository-relative exclusions, with one glob per line. A trailing slash excludes a subtree, and lines beginning with # are comments. Exclusions cannot remove critical runtime files, bundled assets, or migration definitions.

## Assets

    php lite assets:build
    php lite assets:watch
    php lite build --assets --output=dist/custom-assets

A normal build verifies the committed assets and source fingerprints without Node. Asset rebuilds use the pinned local tools under tools/frontend. If needed, review the lockfile and explicitly run npm --prefix tools/frontend ci --ignore-scripts on the development machine first. Asset commands do not install dependencies. Start the watcher after installation and stop with Ctrl-C. The Node build retains the existing locked Tailwind and daisyUI compilation and copies the bundled browser libraries and notices. A CSS-only standalone workflow would leave those other refresh steps unresolved.

The manifest fingerprints source views, CSS inputs, dependency pins, and tooling. Rebuild when assets:check names stale inputs. A production build names assets with hash suffixes, rewrites bundled CSS font URLs, and retains verified assets from up to two previous successful local directory outputs when available. Keep existing hashed assets on the target through the transition and upload the new manifest last. See [release management](releases.md).

## Versions

Use --version=VERSION to set the application version explicitly or --bump=patch, --bump=minor, or --bump=major to increment it from the last successful build. LITEPHP_APP_VERSION supplies the configured application version and takes effect on subsequent builds when changed. A build without a version change keeps the successful version. The framework version comes from config/release.php.

Every successful build gets a fresh release ID and UTC timestamp. Stable payloads retain their checksums, while the release manifest and archive change with the build identifier. Build history is local under dist. The version command also shows metadata from a built package and the installed release if recorded.
