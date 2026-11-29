<?php

namespace App\Models;

use App\Enums\DsrStatus;
use App\Models\Concerns\BelongsToCompany;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $company_id
 * @property int $project_id
 * @property int|null $project_job_id
 * @property Carbon|null $report_date
 * @property int|null $submitted_by_employee_id
 * @property int|null $submitted_by_contractor_id
 * @property string|null $weather
 * @property int|null $manpower_total
 * @property string|null $remarks
 * @property DsrStatus $status
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property-read Project $project
 * @property-read ProjectJob|null $projectJob
 * @property-read Employee|null $submittedBy
 * @property-read Contractor|null $submittedByContractor
 */
class DailySiteReport extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'project_id',
        'project_job_id',
        'report_date',
        'submitted_by_employee_id',
        'submitted_by_contractor_id',
        'weather',
        'manpower_total',
        'remarks',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'manpower_total' => 'integer',
            'status' => DsrStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<ProjectJob, $this> */
    public function projectJob(): BelongsTo
    {
        return $this->belongsTo(ProjectJob::class);
    }

    /** @return BelongsTo<Employee, $this> */
    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'submitted_by_employee_id');
    }

    /** @return BelongsTo<Contractor, $this> */
    public function submittedByContractor(): BelongsTo
    {
        return $this->belongsTo(Contractor::class, 'submitted_by_contractor_id');
    }

    public function submitterName(): ?string
    {
        $submittedBy = $this->submittedBy;

        if ($submittedBy !== null) {
            return $submittedBy->name;
        }

        return $this->submittedByContractor?->name;
    }

    /** @return BelongsTo<User, $this> */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<DsrManpower, $this> */
    public function manpower(): HasMany
    {
        return $this->hasMany(DsrManpower::class);
    }

    /** @return HasMany<DsrEquipment, $this> */
    public function equipment(): HasMany
    {
        return $this->hasMany(DsrEquipment::class);
    }

    /** @return HasMany<DsrMaterial, $this> */
    public function materials(): HasMany
    {
        return $this->hasMany(DsrMaterial::class);
    }

    /** @return HasMany<DsrPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(DsrPhoto::class);
    }
}
