<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Employee share of a statutory contribution. The official tables are wage bands, so the amount is
 * worked out from the band and not from the exact wage.
 */
class StatutoryRate extends Model
{
    public const SCHEMES = ['epf' => 'EPF (KWSP)', 'socso' => 'SOCSO (PERKESO)', 'eis' => 'EIS (PERKESO)'];

    protected $fillable = [
        'scheme',
        'wage_from',
        'wage_to',
        'band_width',
        'employee_rate',
        'wage_ceiling',
        'effective_from',
        'effective_to',
        'source_url',
    ];

    protected function casts(): array
    {
        return [
            'wage_from' => 'decimal:2',
            'wage_to' => 'decimal:2',
            'band_width' => 'integer',
            'employee_rate' => 'decimal:3',
            'wage_ceiling' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    public function scopeEffectiveOn(Builder $query, Carbon $date): void
    {
        $query->whereDate('effective_from', '<=', $date->toDateString())
            ->where(fn (Builder $q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date->toDateString()));
    }

    public function covers(float $wages): bool
    {
        return $wages > (float) $this->wage_from && ($this->wage_to === null || $wages <= (float) $this->wage_to);
    }

    /**
     * EPF uses the top of the wage band and rounds up to the next ringgit. SOCSO and EIS use the middle
     * of the band, which matches the PERKESO tables for wages above RM200.
     */
    public function employeeShare(float $wages): float
    {
        $wages = $this->wage_ceiling === null ? $wages : min($wages, (float) $this->wage_ceiling);
        $bandTop = $this->band_width > 0 ? ceil(round($wages / $this->band_width, 6)) * $this->band_width : $wages;

        if ($this->scheme === 'epf') {
            return ceil(round($bandTop * (float) $this->employee_rate / 100, 6));
        }

        return round(($bandTop - $this->band_width / 2) * (float) $this->employee_rate / 100, 2);
    }
}
