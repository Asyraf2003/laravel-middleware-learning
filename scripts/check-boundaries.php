<?php

declare(strict_types=1);

// Run without Composer or Laravel so a framework import in the inner layers fails early.
$root = dirname(__DIR__).'/app/';
$allowed = [
    'Core' => ['Core'],
    'Ports' => ['Core', 'Ports'],
    'Application' => ['Core', 'Ports', 'Application'],
    'Adapters/In' => ['Core', 'Application', 'Adapters/In'],
    'Adapters/Out' => ['Core', 'Ports', 'Adapters/Out', 'Models'],
];
$errors = [];
$files = 0;
foreach ($allowed as $layer => $dependencies) {
    $pure = ! str_starts_with($layer, 'Adapters/');
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.$layer)) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $files++;
        $path = substr($file->getPathname(), strlen($root));
        $tokens = PhpToken::tokenize(file_get_contents($file->getPathname()), TOKEN_PARSE);
        $namespace = 'App\\'.str_replace('/', '\\', dirname($path));
        $previous = null;
        foreach ($tokens as $i => $token) {
            if ($token->isIgnorable()) {
                continue;
            }
            $symbol = ltrim($token->text, '\\');
            $violation = false;
            if ($previous?->id === T_NAMESPACE) {
                $violation = $symbol !== $namespace;
            } elseif ($token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE])) {
                if (str_starts_with($symbol, 'App\\')) {
                    $local = str_replace('\\', '/', substr($symbol, 4));
                    $violation = ! array_filter($dependencies, fn ($prefix) => str_starts_with($local, $prefix.'/'));
                } elseif ($pure) {
                    $violation = ! in_array($symbol, ['InvalidArgumentException', 'RuntimeException'], true);
                }
            } elseif ($pure && $token->id === T_STRING && ($tokens[$i + 1]->text ?? '') === '('
                && ! in_array($previous?->id, [T_FUNCTION, T_NEW, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON], true)) {
                $violation = ! in_array($symbol, [
                    'array_column', 'array_diff', 'array_filter', 'array_intersect', 'array_is_list',
                    'array_keys', 'array_map', 'array_unique', 'array_values', 'count', 'in_array',
                    'is_array', 'is_string', 'preg_match', 'strlen', 'trim',
                ], true);
            }
            if ($violation) {
                $errors[] = "{$path}:{$token->line} invalid dependency {$symbol}";
            }
            $previous = $token;
        }
    }
}
if ($errors) {
    fwrite(STDERR, implode(PHP_EOL, $errors).PHP_EOL);
    exit(1);
}
echo "Hexagonal boundaries OK ({$files} files)".PHP_EOL;
