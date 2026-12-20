<?php

namespace Shetabit\Multipay\Tests;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionProperty;

/**
 * A long-running process (RoadRunner, Swoole, FrankenPHP in worker mode, Laravel Octane) handles
 * many requests with the same PHP state, so the package keeps nothing between two payments, and
 * neither reads nor changes the state of the process.
 */
class LongRunningProcessTest extends TestCase
{
    /**
     * The super globals, which hold the current request only where PHP starts afresh for every request.
     */
    private const array SUPER_GLOBALS = [
        '$_COOKIE', '$_ENV', '$_FILES', '$_GET', '$_POST', '$_REQUEST', '$_SERVER', '$_SESSION', '$GLOBALS',
    ];

    /**
     * The functions that change the state of the whole process.
     */
    private const array PROCESS_SETTERS = [
        'date_default_timezone_set', 'ini_alter', 'ini_set', 'putenv', 'register_shutdown_function',
        'session_start', 'set_error_handler', 'set_exception_handler', 'set_time_limit', 'setlocale',
    ];

    public function testNoClassKeepsStaticState(): void
    {
        $state = [];

        foreach ($this->classes() as $class) {
            $reflection = new ReflectionClass($class);

            foreach ($reflection->getProperties(ReflectionProperty::IS_STATIC) as $property) {
                if ($property->getDeclaringClass()->getName() === $class) {
                    $state[] = $class.'::$'.$property->getName();
                }
            }

            foreach ($reflection->getMethods() as $method) {
                if ($method->getDeclaringClass()->getName() === $class && $method->getStaticVariables() !== []) {
                    $state[] = $class.'::'.$method->getName().'()';
                }
            }
        }

        $this->assertSame([], $state, 'Keep this state on an instance, or every payment of the process shares it.');
    }

    public function testNoCodeReadsTheSuperGlobalsOrChangesTheProcess(): void
    {
        $found = [];

        foreach ($this->sourceFiles() as $file => $path) {
            $tokens = token_get_all((string) file_get_contents($path));

            foreach ($tokens as $index => $token) {
                if (!is_array($token)) {
                    continue;
                }

                [$id, $text, $line] = $token;

                if ($id === T_VARIABLE && in_array($text, self::SUPER_GLOBALS, true)
                    && !($file === 'Request.php' && in_array($text, ['$_GET', '$_POST'], true))
                ) {
                    $found[] = "$file:$line $text";
                }

                if (in_array($id, [T_STRING, T_NAME_FULLY_QUALIFIED], true)
                    && in_array(strtolower(ltrim($text, '\\')), self::PROCESS_SETTERS, true)
                    && $this->isFunctionCall($tokens, $index)
                ) {
                    $found[] = "$file:$line $text()";
                }
            }
        }

        $this->assertSame(
            [],
            $found,
            'Read the request with $this->getRequest(), and leave the state of the process to the application.'
        );
    }

    /**
     * The PHP files of the package, as a pair of their path in src => their full path.
     *
     * @return array<string, string>
     */
    private function sourceFiles(): array
    {
        $root = dirname(__DIR__).'/src/';
        $files = [];

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $files[substr($file->getPathname(), strlen($root))] = $file->getPathname();
            }
        }

        ksort($files);

        return $files;
    }

    /**
     * The classes, interfaces, traits and enums of the package.
     *
     * @return list<class-string>
     */
    private function classes(): array
    {
        $classes = [];

        foreach (array_keys($this->sourceFiles()) as $file) {
            // a file of functions, like the one of Atipay, has no class
            if (!preg_match('/^[A-Z]\w*\.php$/', basename($file))) {
                continue;
            }

            $class = 'Shetabit\\Multipay\\'.str_replace('/', '\\', substr($file, 0, -4));

            $this->assertTrue(
                class_exists($class) || interface_exists($class) || trait_exists($class) || enum_exists($class),
                "$file does not declare $class."
            );

            $classes[] = $class;
        }

        return $classes;
    }

    /**
     * Whether the name at the given position is a call of a function, and not of a method.
     *
     * @param array<int, array{int, string, int}|string> $tokens
     */
    private function isFunctionCall(array $tokens, int $index): bool
    {
        $previous = $this->significantToken($tokens, $index, -1);
        $next = $this->significantToken($tokens, $index, 1);

        $notBeforeACall = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST];
        $isMember = is_array($previous) && in_array($previous[0], $notBeforeACall, true);

        return !$isMember && $next === '(';
    }

    /**
     * The first token from the given position in the given direction that is not a whitespace or a comment.
     *
     * @param array<int, array{int, string, int}|string> $tokens
     *
     * @return array{int, string, int}|string|null
     */
    private function significantToken(array $tokens, int $index, int $direction): array|string|null
    {
        for ($i = $index + $direction; isset($tokens[$i]); $i += $direction) {
            if (!is_array($tokens[$i]) || !in_array($tokens[$i][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                return $tokens[$i];
            }
        }

        return null;
    }
}
