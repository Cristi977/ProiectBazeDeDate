<?php

namespace App\Models;

use App\Models\Concerns\HasRoleTablePermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rol extends Model
{
    use HasRoleTablePermissions;

    protected $table = 'roluri';

    protected $primaryKey = 'ID_Rol';

    public $timestamps = false;

    protected $fillable = [
        'Nume',
        'Descriere',
    ];

    protected $casts = [
        'ID_Rol' => 'integer',
    ];

    public function utilizatori(): HasMany
    {
        return $this->hasMany(Utilizator::class, 'ID_Rol', 'ID_Rol');
    }
}
