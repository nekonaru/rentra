<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAdmin extends Model
{
    use HasFactory;

    protected $table = 'log_admin';

    protected $fillable = ['admin_id', 'aktivitas', 'keterangan'];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
