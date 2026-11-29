<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TarifMusim extends Model
{
    use HasFactory;

    protected $table = 'tarif_musim';

    protected $fillable = ['rental_id', 'nama', 'mulai', 'selesai', 'tarif_per_hari', 'aktif'];

    protected function casts(): array
    {
        return [
            'mulai' => 'date',
            'selesai' => 'date',
            'tarif_per_hari' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }
}
