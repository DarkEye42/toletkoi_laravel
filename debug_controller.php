<?php
require 'vendor/autoload.php';
$c = new ReflectionClass('App\Http\Controllers\User\InvitationController');
echo 'File: ' . $c->getFileName() . PHP_EOL;
echo 'Namespace: ' . $c->getNamespaceName() . PHP_EOL;