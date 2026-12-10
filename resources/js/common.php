<?php
header('Content-Type: application/javascript; charset=UTF-8');
require_once __DIR__ . '/../../system/configs/config.inc.php';
require_once __DIR__ . '/../../system/configs/localconfig.inc.php';

if (isset($GLOBALS['CONFIG']['www-root'])) {
    $base = rtrim($GLOBALS['CONFIG']['www-root'], '/') . '/';
    echo 'var URLroot = typeof URLroot === "string" ? URLroot : ', json_encode($base, JSON_HEX_TAG), ";\n";
}
readfile(__DIR__ . '/common.js');
