<?php

return (new PhpCsFixer\Config)
    ->setUsingCache(false)
    ->setRules(
        [
            'array_syntax'    => ['syntax' => 'short'],
            'ordered_imports' => [
                'imports_order' => ['class', 'function', 'const'],
            ],
        ]
    )
    ->setFinder(
        (new PhpCsFixer\Finder())
            ->exclude([])
            ->in(__DIR__ . '/src')
    );
