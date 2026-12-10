<?php

namespace App\Models;

use App\Models\Concerns\HasRoleTablePermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsumMaterial extends Model
{
    use HasRoleTablePermissions;

    protected $table = 'consum_materiale';

    protected $primaryKey = 'ID_Consum';

    public $timestamps = false;

    protected $fillable = [
        'ID_Executie',
        'ID_Intrare',
        'Cantitate_Consumata',
        'Cantitate_Rebut',
    ];

    protected $casts = [
        'ID_Executie' => 'integer',
        'ID_Intrare' => 'integer',
        'Cantitate_Consumata' => 'decimal:4',
        'Cantitate_Rebut' => 'decimal:4',
    ];

    public function executie(): BelongsTo
    {
        return $this->belongsTo(
            ExecutieOperatie::class,
            'ID_Executie',
            'ID_Executie'
        );
    }

    public function intrare(): BelongsTo
    {
        return $this->belongsTo(
            IntrareMaterial::class,
            'ID_Intrare',
            'ID_Intrare'
        );
    }
}
