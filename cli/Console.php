<?php

declare(strict_types=1);

namespace LitePHP\Cli;

use InvalidArgumentException;
use LitePHP\Application\Application;
use RuntimeException;

final class Console
{
    private const GENERATORS = [
        'controller' => 'Controllers', 'model' => 'Models', 'service' => 'Services',
        'middleware' => 'Middleware', 'validator' => 'Validators',
    ];

    public function __construct(private readonly string $root, private readonly Application $app)
    {
    }

    public function run(array $arguments): int
    {
        $command = array_shift($arguments) ?? 'help';
        if (str_starts_with($command, 'create:')) {
            $this->generate(substr($command, 7), $arguments);
            return 0;
        }
        if ($arguments !== []) {
            throw new InvalidArgumentException('This command accepts no arguments.');
        }

        switch ($command) {
            case 'about':
                echo "LitePHP 1.0.0\nPHP ", PHP_VERSION, "\n";
                return 0;
            case 'doctor':
                $writable = is_writable($this->root . '/storage');
                echo 'Storage writable ', $writable ? "yes\n" : "no\n";
                echo 'PDO drivers ', class_exists(\PDO::class) ? implode(', ', \PDO::getAvailableDrivers()) : 'unavailable', "\n";
                echo 'Fileinfo ', class_exists(\finfo::class) ? "available\n" : "unavailable\n";
                echo 'Session ', function_exists('session_start') ? "available\n" : "unavailable\n";
                return $writable ? 0 : 1;
            case 'route:list':
                foreach ($this->app->router->routes() as $route) {
                    printf("%-24s %-30s %s\n", implode('|', $route->methods), $route->path, $route->name ?? '');
                }
                return 0;
            case 'help':
                echo "Usage: php lite about|doctor|route:list|create:<type> <ClassName>\n";
                echo 'Types: ', implode(', ', array_keys(self::GENERATORS)), "\n";
                return 0;
            default:
                throw new InvalidArgumentException("Unknown command $command.");
        }
    }

    private function generate(string $type, array $arguments): void
    {
        $name = $arguments[0] ?? '';
        $namespace = self::GENERATORS[$type] ?? null;
        if ($namespace === null || count($arguments) !== 1 || !preg_match('/^[A-Z][A-Za-z0-9_]{0,79}$/D', $name)) {
            throw new InvalidArgumentException('Choose a supported generator and a PascalCase class name.');
        }
        $reserved = ['int', 'float', 'bool', 'string', 'void', 'never', 'null', 'true', 'false', 'mixed',
            'object', 'array', 'callable', 'iterable', 'resource', 'numeric', 'parent', 'self'];
        if (in_array(strtolower($name), $reserved, true) || token_get_all('<?php ' . $name)[1][0] !== T_STRING) {
            throw new InvalidArgumentException('The class name is reserved.');
        }
        $parent = $this->root . '/app';
        $directory = $parent . '/' . $namespace;
        if (is_link($parent) || is_link($directory)
            || (!is_dir($directory) && !mkdir($directory, 0755) && !is_dir($directory))) {
            throw new RuntimeException('Unable to use the generated class directory.');
        }
        foreach (scandir($directory) ?: [] as $entry) {
            if (strcasecmp($entry, "$name.php") === 0) {
                throw new RuntimeException('A file with the requested name already exists.');
            }
        }
        $path = "$directory/$name.php";
        $handle = @fopen($path, 'x');
        if ($handle === false) {
            throw new RuntimeException('Unable to exclusively create the generated file.');
        }
        $content = "<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\$namespace;\n\n" . $this->classBody($type, $name);
        try {
            if (fwrite($handle, $content) !== strlen($content)) {
                throw new RuntimeException('Unable to write generated class.');
            }
        } catch (\Throwable $error) {
            fclose($handle);
            unlink($path);
            throw $error;
        }
        fclose($handle);
        echo "Created app/$namespace/$name.php\n";
    }

    private function classBody(string $type, string $name): string
    {
        return match ($type) {
            'model' => "final class $name extends \\LitePHP\\Database\\Model\n{\n    protected const TABLE = '" . strtolower($name) . "';\n}\n",
            'middleware' => "final class $name implements \\LitePHP\\Middleware\\Middleware\n{\n"
                . "    public function process(\\LitePHP\\Http\\Request \$request, callable \$next): \\LitePHP\\Http\\Response\n"
                . "    {\n        return \$next(\$request);\n    }\n}\n",
            'controller' => "final class $name\n{\n"
                . "    public function index(\\LitePHP\\Http\\Request \$request): \\LitePHP\\Http\\Response\n"
                . "    {\n        return \\LitePHP\\Http\\Response::html('$name');\n    }\n}\n",
            default => "final class $name\n{\n}\n",
        };
    }
}
