<?php

namespace App\Models;

use App\Models\Concerns\HasRoleTablePermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Productie extends Model
{
    use HasRoleTablePermissions;

    public const STARI = [
        'Planificata',
        'In_lucru',
        'Suspendata',
        'Finalizata',
        'Anulata',
    ];

    protected $table = 'productie';

    protected $primaryKey = 'ID_Productie';

    public $timestamps = false;

    protected $fillable = [
        'ID_Comanda',
        'ID_Produs',
        'ID_Pas_Curent',
        'Cantitate_Planificata',
        'Stare',
        'Data_Inceput',
        'Data_Finalizare',
    ];

    protected $casts = [
        'ID_Comanda' => 'integer',
        'ID_Produs' => 'integer',
        'ID_Pas_Curent' => 'integer',
        'Cantitate_Planificata' => 'integer',
        'Data_Inceput' => 'datetime',
        'Data_Finalizare' => 'datetime',
    ];

    public function comanda(): BelongsTo
    {
        return $this->belongsTo(
            Comanda::class,
            'ID_Comanda',
            'ID_Comanda'
        );
    }

    public function produs(): BelongsTo
    {
        return $this->belongsTo(Produs::class, 'ID_Produs', 'ID_Produs');
    }

    public function pasCurent(): BelongsTo
    {
        return $this->belongsTo(
            PasPrelucrare::class,
            'ID_Pas_Curent',
            'ID_Pas'
        );
    }

    public function executii(): HasMany
    {
        return $this->hasMany(
            ExecutieOperatie::class,
            'ID_Productie',
            'ID_Productie'
        );
    }

    public function receptii(): HasMany
    {
        return $this->hasMany(Receptie::class, 'ID_Productie', 'ID_Productie');
    }
}
