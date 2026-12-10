<?php

require 'vendor/autoload.php';
echo 'Loading VerificationController...';
class_exists('App\Http\Controllers\User\VerificationController') or exit('NOT FOUND');
echo "VerificationController exists\n";

class_exists('App\Http\Controllers\User\SelfDeclarationController') or exit('NOT FOUND');
echo "SelfDeclarationController exists\n";
