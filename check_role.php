<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::where('personal_number', 'TRP001')->first();

if ($user) {
    $user->load('role');
    echo $user->role->name;
} else {
    echo 'User not found';
}

$kernel->terminate($app);