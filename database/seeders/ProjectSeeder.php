<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        // Create active projects
        Project::factory(8)->active()->create();
        
        // Create completed projects
        Project::factory(3)->completed()->create();
        
        // Create additional projects with various statuses
        Project::factory(4)->create();
    }
}
