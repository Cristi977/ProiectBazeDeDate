<?php

namespace App\Models;

use App\Models\Concerns\HasRoleTablePermissions;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Utilizator extends Authenticatable
{
    use HasRoleTablePermissions;

    protected $table = 'utilizatori';

    protected $primaryKey = 'ID_Utilizator';

    public $timestamps = false;

    protected $fillable = [
        'ID_Rol',
        'Nume',
        'Email',
        'Parola_Hash',
        'Activ',
        'Data_Creare',
    ];

    protected $hidden = [
        'Parola_Hash',
    ];

    protected $casts = [
        'ID_Rol' => 'integer',
        'Activ' => 'boolean',
        'Data_Creare' => 'datetime',
    ];

    protected $authPasswordName = 'Parola_Hash';

    public function getAuthPassword(): string
    {
        return $this->Parola_Hash;
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'ID_Rol', 'ID_Rol');
    }

    public function comenziGestionate(): HasMany
    {
        return $this->hasMany(Comanda::class, 'ID_Manager', 'ID_Utilizator');
    }

    public function produseDefinite(): HasMany
    {
        return $this->hasMany(Produs::class, 'ID_Inginer', 'ID_Utilizator');
    }

    public function intrari(): HasMany
    {
        return $this->hasMany(IntrareMaterial::class, 'ID_Utilizator', 'ID_Utilizator');
    }

    public function executii(): HasMany
    {
        return $this->hasMany(ExecutieOperatie::class, 'ID_Operator', 'ID_Utilizator');
    }

    public function receptii(): HasMany
    {
        return $this->hasMany(Receptie::class, 'ID_Utilizator', 'ID_Utilizator');
    }

    public function iesiri(): HasMany
    {
        return $this->hasMany(GestionareIesire::class, 'ID_Utilizator', 'ID_Utilizator');
    }

    public function alerteRezolvate(): HasMany
    {
        return $this->hasMany(
            AlertaMaterial::class,
            'ID_Utilizator_Rezolvare',
            'ID_Utilizator'
        );
    }
}
