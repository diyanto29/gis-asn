<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatTopsis extends Model
{
    protected $table = 'riwayat_topsis';

    protected $fillable = [
        'user_id',
        'mode',
        'target_id',
        'target_label',
        'target_sublabel',
        'radius_label',
        'total_alternatif',
        'top1_label',
        'top1_vi',
        'kriteria_snapshot',
        'hasil_ranking',
        'catatan',
    ];

    protected $casts = [
        'total_alternatif' => 'integer',
        'top1_vi' => 'float',
        'kriteria_snapshot' => 'array',
        'hasil_ranking' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
