<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_name',
        'quantity',
        'unit',
        'location',
        'status',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    // Define status constants based on quantity thresholds
    const STATUS_CRITICAL = 'CRITICAL';  // ≤ 10
    const STATUS_LOW = 'LOW';            // ≤ 50
    const STATUS_MEDIUM = 'MEDIUM';      // ≤ 200
    const STATUS_HIGH = 'HIGH';          // > 200

    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_CRITICAL => 'Critical',
            self::STATUS_LOW => 'Low',
            self::STATUS_MEDIUM => 'Medium',
            self::STATUS_HIGH => 'High',
        ];
    }

    /**
     * Calculate status based on quantity
     */
    public function calculateStatus(): string
    {
        if ($this->quantity <= 10) {
            return self::STATUS_CRITICAL;
        } elseif ($this->quantity <= 50) {
            return self::STATUS_LOW;
        } elseif ($this->quantity <= 200) {
            return self::STATUS_MEDIUM;
        } else {
            return self::STATUS_HIGH;
        }
    }

    /**
     * Automatically update status when quantity changes
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            // Auto-calculate status based on quantity
            $model->status = $model->calculateStatus();
        });
    }

        public function getStatusColor(): string
    {
        return match($this->status) {
            self::STATUS_CRITICAL => '#dc2626', // red-600
            self::STATUS_LOW => '#f59e0b',      // amber-500
            self::STATUS_MEDIUM => '#3b82f6',   // blue-500
            self::STATUS_HIGH => '#10b981',     // emerald-500
            default => '#6b7280',               // gray-500
        };
    }

    public function getStatusIcon(): string
    {
        return match($this->status) {
            self::STATUS_CRITICAL => 'heroicon-o-exclamation-triangle',
            self::STATUS_LOW => 'heroicon-o-exclamation-circle',
            self::STATUS_MEDIUM => 'heroicon-o-information-circle',
            self::STATUS_HIGH => 'heroicon-o-check-circle',
            default => 'heroicon-o-question-mark-circle',
        };
    }
}