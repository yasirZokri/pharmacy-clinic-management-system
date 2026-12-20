<?php

namespace App\Models;

use App\Enums\VisitStatus;
use Database\Factories\VisitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['patient_id', 'doctor_id', 'visit_date', 'status', 'complaint', 'diagnosis', 'prescription_text', 'consultation_fee', 'consultation_paid', 'consultation_paid_at'])]
class Visit extends Model
{
    /** @use HasFactory<VisitFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'status' => VisitStatus::class,
            'consultation_fee' => 'decimal:2',
            'consultation_paid' => 'decimal:2',
            'consultation_paid_at' => 'datetime',
        ];
    }


    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function doctorName(): string
    {
        return $this->doctor?->name ?: (string) config('pharmacy.doctor_name', '');
    }

    public function consultationRemaining(): float
    {
        return round(max(0, (float) $this->consultation_fee - (float) $this->consultation_paid), 2);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function debts(): HasMany
    {
        return $this->hasMany(Debt::class);
    }
}
