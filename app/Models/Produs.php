<?php

namespace App\Models;

use App\Models\Concerns\HasRoleTablePermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Produs extends Model
{
    use HasRoleTablePermissions;

    protected $table = 'produse';

    protected $primaryKey = 'ID_Produs';

    public $timestamps = false;

    protected $fillable = [
        'ID_Inginer',
        'Cod_Produs',
        'Nume',
        'Pret_Unitate',
        'Activ',
    ];

    protected $casts = [
        'ID_Inginer' => 'integer',
        'Pret_Unitate' => 'decimal:4',
        'Activ' => 'boolean',
    ];

    public function inginer(): BelongsTo
    {
        return $this->belongsTo(
            Utilizator::class,
            'ID_Inginer',
            'ID_Utilizator'
        );
    }

    public function materiale(): BelongsToMany
    {
        return $this->belongsToMany(
            Material::class,
            'retetar',
            'ID_Produs',
            'ID_Material',
            'ID_Produs',
            'ID_Material'
        )->withPivot('Cantitate_Standard');
    }

    public function pasiPrelucrare(): HasMany
    {
        return $this->hasMany(PasPrelucrare::class, 'ID_Produs', 'ID_Produs')
            ->orderBy('Ordine_Executie');
    }

    public function stoc(): HasOne
    {
        return $this->hasOne(Stoc::class, 'ID_Produs', 'ID_Produs');
    }

    public function comenzi(): BelongsToMany
    {
        return $this->belongsToMany(
            Comanda::class,
            'detalii_comanda',
            'ID_Produs',
            'ID_Comanda',
            'ID_Produs',
            'ID_Comanda'
        )->withPivot([
            'Cantitate_Comandata',
            'Pret_Unitate',
        ]);
    }
}
