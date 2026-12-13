<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class FotoUnit extends Model
{
    use HasFactory;

    protected $table = 'foto_unit';

    protected $fillable = ['unit_id', 'jalur', 'urutan'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function getThumbUrlAttribute(): ?string
    {
        if ($this->jalur === null || $this->jalur === '') {
            return null;
        }

        $thumb = 'unit/thumb-'.basename($this->jalur);

        return Storage::disk('public')->exists($thumb)
            ? Storage::disk('public')->url($thumb)
            : Storage::disk('public')->url($this->jalur);
    }
}
