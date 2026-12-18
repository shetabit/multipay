<?php

use Rector\CodeQuality\Rector\Catch_\ThrowWithPreviousExceptionRector;
use Rector\Config\RectorConfig;
use Rector\TypeDeclaration\Rector\StmtsAwareInterface\SafeDeclareStrictTypesRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/config',
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withSkip([
        // The drivers pass the values of a gateway's callback around as they come in,
        // where a numeric string standing in for a number is normal. Turning strict
        // types on would have to happen for the whole package at once, and with a
        // careful look at every driver.
        SafeDeclareStrictTypesRector::class,

        // Bajet translates internal RuntimeExceptions at its public boundary without
        // attaching previous exceptions so network/credential internals stay hidden.
        ThrowWithPreviousExceptionRector::class => [
            __DIR__.'/src/Drivers/Bajet/Bajet.php',
        ],
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
        privatization: true,
    )
    ->withPhpSets();
