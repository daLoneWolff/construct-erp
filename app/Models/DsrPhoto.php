<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\DecimalFormat;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $company_id
 * @property int $daily_site_report_id
 * @property string $filename
 * @property int $size_bytes
 * @property string|null $mime
 * @property string|null $path_mock
 * @property string|null $path
 * @property-read string $size_label
 */
class DsrPhoto extends Model
{
    use BelongsToCompany;

    protected $table = 'dsr_photos';

    protected $fillable = [
        'company_id',
        'daily_site_report_id',
        'filename',
        'size_bytes',
        'mime',
        'path_mock',
        'path',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function sizeLabel(): Attribute
    {
        return Attribute::get(fn (): string => DecimalFormat::format($this->size_bytes / 1024, 0).' KB');
    }

    /** @return BelongsTo<DailySiteReport, $this> */
    public function dailySiteReport(): BelongsTo
    {
        return $this->belongsTo(DailySiteReport::class);
    }

    public function hasStoredFile(): bool
    {
        return filled($this->path);
    }
}
