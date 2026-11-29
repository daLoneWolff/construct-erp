<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->makeSubmittedByEmployeeNullable();

        Schema::table('daily_site_reports', function (Blueprint $table): void {
            $table->foreignId('submitted_by_contractor_id')
                ->nullable()
                ->after('submitted_by_employee_id')
                ->constrained('contractors')
                ->nullOnDelete();

            $table->foreignId('project_job_id')
                ->nullable()
                ->after('project_id')
                ->constrained('project_jobs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('daily_site_reports', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('project_job_id');
            $table->dropConstrainedForeignId('submitted_by_contractor_id');
        });

        $this->makeSubmittedByEmployeeNotNull();
    }

    private function makeSubmittedByEmployeeNullable(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE daily_site_reports ALTER COLUMN submitted_by_employee_id DROP NOT NULL');

            return;
        }

        Schema::table('daily_site_reports', function (Blueprint $blueprint): void {
            $blueprint->unsignedBigInteger('submitted_by_employee_id')->nullable()->change();
        });
    }

    private function makeSubmittedByEmployeeNotNull(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE daily_site_reports ALTER COLUMN submitted_by_employee_id SET NOT NULL');

            return;
        }

        Schema::table('daily_site_reports', function (Blueprint $blueprint): void {
            $blueprint->unsignedBigInteger('submitted_by_employee_id')->nullable(false)->change();
        });
    }
};
