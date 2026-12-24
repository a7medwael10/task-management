<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $projects = [
            'Website Redesign',
            'Mobile App',
            'Internal Tools',
            'Q4 Planning',
        ];

        foreach ($projects as $name) {
            Project::firstOrCreate(['name' => $name]);
        }
    }
}
