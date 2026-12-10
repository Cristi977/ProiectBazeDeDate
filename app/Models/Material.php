<?php

namespace App\Models;

use App\Models\Concerns\HasRoleTablePermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Material extends Model
{
    use HasRoleTablePermissions;

    protected $table = 'materiale';

    protected $primaryKey = 'ID_Material';

    public $timestamps = false;

    protected $fillable = [
        'Cod_Material',
        'Nume',
        'Unitate_Masura',
        'Prag_Minim',
        'Activ',
    ];

    protected $casts = [
        'Prag_Minim' => 'decimal:4',
        'Activ' => 'boolean',
    ];

    public function produse(): BelongsToMany
    {
        return $this->belongsToMany(
            Produs::class,
            'retetar',
            'ID_Material',
            'ID_Produs',
            'ID_Material',
            'ID_Produs'
        )->withPivot('Cantitate_Standard');
    }

    public function intrari(): HasMany
    {
        return $this->hasMany(
            IntrareMaterial::class,
            'ID_Material',
            'ID_Material'
        );
    }

    public function consumuri(): HasManyThrough
    {
        return $this->hasManyThrough(
            ConsumMaterial::class,
            IntrareMaterial::class,
            'ID_Material',
            'ID_Intrare',
            'ID_Material',
            'ID_Intrare'
        );
    }

    public function alerte(): HasMany
    {
        return $this->hasMany(
            AlertaMaterial::class,
            'ID_Material',
            'ID_Material'
        );
    }

    public function stocDisponibil(): float
    {
        $intrari = $this->intrari()->sum('Cantitate');
        $consumuri = $this->consumuri()->sum('Cantitate_Consumata');

        return (float) $intrari - (float) $consumuri;
    }
}
