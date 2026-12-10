<?php

namespace App\Models;

use App\Models\Concerns\HasRoleTablePermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comanda extends Model
{
    use HasRoleTablePermissions;

    public const STARI = [
        'Asteptare',
        'Productie',
        'Finalizata',
        'Livrata',
        'Anulata',
    ];

    protected $table = 'comenzi';

    protected $primaryKey = 'ID_Comanda';

    public $timestamps = false;

    protected $fillable = [
        'ID_Manager',
        'Client',
        'Data_Inregistrare',
        'Termen_Limita',
        'Stare',
    ];

    protected $casts = [
        'ID_Manager' => 'integer',
        'Data_Inregistrare' => 'date',
        'Termen_Limita' => 'date',
    ];

    public function manager(): BelongsTo
    {
        return $this->belongsTo(
            Utilizator::class,
            'ID_Manager',
            'ID_Utilizator'
        );
    }

    public function produse(): BelongsToMany
    {
        return $this->belongsToMany(
            Produs::class,
            'detalii_comanda',
            'ID_Comanda',
            'ID_Produs',
            'ID_Comanda',
            'ID_Produs'
        )->withPivot([
            'Cantitate_Comandata',
            'Pret_Unitate',
        ]);
    }

    public function productii(): HasMany
    {
        return $this->hasMany(Productie::class, 'ID_Comanda', 'ID_Comanda');
    }

    public function iesiri(): HasMany
    {
        return $this->hasMany(
            GestionareIesire::class,
            'ID_Comanda',
            'ID_Comanda'
        );
    }

    public function calculeazaPretTotal(): float
    {
        return (float) $this->produse->sum(
            fn (Produs $produs): float => (float) $produs->pivot->Cantitate_Comandata
                * (float) $produs->pivot->Pret_Unitate
        );
    }
}
