<?php

namespace App\Models;

use App\Models\Concerns\HasRoleTablePermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receptie extends Model
{
    use HasRoleTablePermissions;

    protected $table = 'receptie';

    protected $primaryKey = 'ID_Receptie';

    public $timestamps = false;

    protected $fillable = [
        'ID_Productie',
        'ID_Comanda',
        'ID_Utilizator',
        'Data_Receptie',
        'Cantitate',
    ];

    protected $casts = [
        'ID_Productie' => 'integer',
        'ID_Comanda' => 'integer',
        'ID_Utilizator' => 'integer',
        'Data_Receptie' => 'datetime',
        'Cantitate' => 'integer',
    ];

    public function productie(): BelongsTo
    {
        return $this->belongsTo(
            Productie::class,
            'ID_Productie',
            'ID_Productie'
        );
    }

    public function comanda(): BelongsTo
    {
        return $this->belongsTo(
            Comanda::class,
            'ID_Comanda',
            'ID_Comanda'
        );
    }

    public function utilizator(): BelongsTo
    {
        return $this->belongsTo(
            Utilizator::class,
            'ID_Utilizator',
            'ID_Utilizator'
        );
    }
}
