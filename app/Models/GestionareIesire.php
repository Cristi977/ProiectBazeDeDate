<?php

namespace App\Models;

use App\Models\Concerns\HasRoleTablePermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GestionareIesire extends Model
{
    use HasRoleTablePermissions;

    protected $table = 'gestionare_iesiri';

    protected $primaryKey = 'ID_Iesire';

    public $timestamps = false;

    protected $fillable = [
        'ID_Comanda',
        'ID_Produs',
        'ID_Utilizator',
        'Data_Iesire',
        'Cantitate',
        'Document_Iesire',
    ];

    protected $casts = [
        'ID_Comanda' => 'integer',
        'ID_Produs' => 'integer',
        'ID_Utilizator' => 'integer',
        'Data_Iesire' => 'datetime',
        'Cantitate' => 'integer',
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

    public function utilizator(): BelongsTo
    {
        return $this->belongsTo(
            Utilizator::class,
            'ID_Utilizator',
            'ID_Utilizator'
        );
    }
}
