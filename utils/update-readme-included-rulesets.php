<?php

declare(strict_types=1);

$root       = dirname(__DIR__);
$readmeFile = $root . '/README.md';

$readJson = static function (string $file): stdClass {
    if (! is_file($file)) {
        fwrite(STDERR, $file . " not found\n");

        exit(1);
    }

    $json = json_decode((string) file_get_contents($file), false, 512, JSON_THROW_ON_ERROR);
    assert($json instanceof stdClass);

    return $json;
};

$composer = $readJson($root . '/composer.json');
$lock     = $readJson($root . '/composer.lock');

// Only list what we require directly, and that registers itself with phpstan/extension-installer.
// This leaves out PHPStan itself, and the extension installer.
$packages = [];
foreach ($lock->packages as $package) {
    if (! isset($composer->require->{$package->name}, $package->extra->phpstan)) {
        continue;
    }

    $packages[] = $package->name;
}

if ($packages === []) {
    fwrite(STDERR, "No rulesets found in composer.lock\n");

    exit(1);
}

sort($packages, SORT_STRING);

$list = implode(
    "\n",
    array_map(
        static fn (string $package): string => sprintf('* [`%1$s`](https://packagist.org/packages/%1$s)', $package),
        $packages,
    ),
);

$readme    = (string) file_get_contents($readmeFile);
$newReadme = preg_replace(
    '/(<!-- included-rulesets:start -->\r?\n)(.*?)(\r?\n<!-- included-rulesets:end -->)/s',
    '${1}' . $list . '${3}',
    $readme,
    1,
    $count,
);

if ($count !== 1 || ! is_string($newReadme)) {
    fwrite(STDERR, "Failed to update the Included rulesets section in README.md\n");

    exit(1);
}

if ($newReadme === $readme) {
    exit(0);
}

file_put_contents($readmeFile, $newReadme);
