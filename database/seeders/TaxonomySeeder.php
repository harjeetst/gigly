<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Jobs\Models\Category;
use App\Domain\Shared\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TaxonomySeeder extends Seeder
{
    public const CATEGORIES = [
        'Web Development' => ['Laravel', 'PHP', 'Vue.js', 'React', 'Tailwind CSS', 'MySQL'],
        'Mobile Development' => ['Flutter', 'Swift', 'Kotlin', 'React Native'],
        'Design' => ['Figma', 'UI Design', 'Logo Design', 'Illustration'],
        'Writing' => ['Copywriting', 'Technical Writing', 'Editing', 'Translation'],
        'Marketing' => ['SEO', 'Google Ads', 'Email Marketing', 'Social Media'],
        'DevOps' => ['Docker', 'AWS', 'Kubernetes', 'CI/CD'],
        'Data' => ['Python', 'Data Analysis', 'Machine Learning', 'ETL'],
        'Video' => ['Video Editing', 'Motion Graphics', 'Animation'],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $category => $skills) {
            Category::query()->firstOrCreate(['slug' => Str::slug($category)], ['name' => $category]);

            foreach ($skills as $skill) {
                Skill::query()->firstOrCreate(['slug' => Str::slug($skill)], ['name' => $skill]);
            }
        }
    }
}
