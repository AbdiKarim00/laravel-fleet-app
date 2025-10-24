<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

try {
    // Update the admin user password
    $user = User::where('email', 'admin@test.com')->first();
    if ($user) {
        $user->password = Hash::make('password');
        $user->save();
        echo "Password reset successfully for admin@test.com\n";
        echo "Email: admin@test.com\n";
        echo "Password: password\n";
    } else {
        echo "User admin@test.com not found\n";
        echo "Available users:\n";
        User::all()->each(function($u) {
            echo "- {$u->email}\n";
        });
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}