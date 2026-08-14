<?php
/* TalentFlow shim: gebruik de centrale Composer-autoloader in de projectroot.
   Draai `composer install` in de projectroot om vendor/ te genereren. */
$root = __DIR__ . '/../../vendor/autoload.php';
if (file_exists($root)) {
    return require $root;
}
die('Dependencies ontbreken. Draai "composer install" in de projectroot.');
