<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::transaction(function () {
            $this->call(RoleAndPermissionSeeder::class);
            $this->call(DemoUserSeeder::class);
            $this->call(DemoCourseSeeder::class);
            $this->call(DemoEnrollmentSeeder::class);
            $this->call(DemoCommunicationSeeder::class);
            $this->call(DemoAssessmentSeeder::class);
            $this->call(DemoSubmissionSeeder::class);
            $this->call(DemoAnalyticsSeeder::class);
        });
    }
}
