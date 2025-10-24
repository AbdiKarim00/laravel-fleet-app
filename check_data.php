<?php

require_once 'vendor/autoload.php';

use Illuminate\Support\Facades\DB;

$app = require_once 'bootstrap/app.php';

// Bootstrap the application
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$db = DB::connection();

echo "Checking assignments with pending_closure status:\n";
$pendingClosures = $db->table('assignments')->where('status', 'pending_closure')->get();
echo "Count: " . $pendingClosures->count() . "\n";
foreach ($pendingClosures as $assignment) {
    echo "ID: {$assignment->id}, Status: {$assignment->status}, Closure Status: " . ($assignment->closure_status ?? 'NULL') . "\n";
}

echo "\nChecking assignments with completed status:\n";
$completed = $db->table('assignments')->where('status', 'completed')->get();
echo "Count: " . $completed->count() . "\n";
foreach ($completed as $assignment) {
    echo "ID: {$assignment->id}, Status: {$assignment->status}, Closure Status: " . ($assignment->closure_status ?? 'NULL') . "\n";
}

echo "\nChecking assignments with requires_review status:\n";
$requiresReview = $db->table('assignments')->where('status', 'requires_review')->get();
echo "Count: " . $requiresReview->count() . "\n";
foreach ($requiresReview as $assignment) {
    echo "ID: {$assignment->id}, Status: {$assignment->status}, Closure Status: " . ($assignment->closure_status ?? 'NULL') . "\n";
}

echo "\nChecking all assignments:\n";
$all = $db->table('assignments')->whereIn('id', [52, 56])->get();
foreach ($all as $assignment) {
    echo "ID: {$assignment->id}, Status: {$assignment->status}, Closure Status: " . ($assignment->closure_status ?? 'NULL') . "\n";
}

echo "\nAll status values:\n";
$statuses = $db->table('assignments')->pluck('status')->unique();
foreach ($statuses as $status) {
    echo "Status: {$status}\n";
}

echo "\nChecking assignment closures:\n";
$closures = $db->table('assignment_closures')->select('id', 'assignment_id', 'closure_status', 'verification_status')->get();
echo "Count: " . $closures->count() . "\n";
foreach ($closures as $closure) {
    echo "ID: {$closure->id}, Assignment ID: {$closure->assignment_id}, Closure Status: {$closure->closure_status}, Verification Status: {$closure->verification_status}\n";
}

echo "\nChecking assignments with closures:\n";
$assignmentsWithClosures = $db->table('assignments')->whereNotNull('closure_status')->get();
echo "Count: " . $assignmentsWithClosures->count() . "\n";
foreach ($assignmentsWithClosures as $assignment) {
    echo "ID: {$assignment->id}, Status: {$assignment->status}, Closure Status: {$assignment->closure_status}\n";
}

