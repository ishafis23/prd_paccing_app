<?php

namespace App\Models;

use App\Enums\MitraStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat perubahan status kemitraan (siapa, kapan, alasan). */
class MitraStatusLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['mitra_profile_id', 'dari', 'ke', 'alasan', 'oleh_user_id'];

    protected function casts(): array
    {
        return [
            'dari' => MitraStatus::class,
            'ke' => MitraStatus::class,
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(MitraProfile::class, 'mitra_profile_id');
    }

    public function oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh_user_id');
    }
}
