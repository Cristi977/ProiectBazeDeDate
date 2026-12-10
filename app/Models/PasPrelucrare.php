<?php

namespace App\Models;

use App\Models\Concerns\HasRoleTablePermissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PasPrelucrare extends Model
{
    use HasRoleTablePermissions;

    protected $table = 'pasi_prelucrare';

    protected $primaryKey = 'ID_Pas';

    public $timestamps = false;

    protected $fillable = [
        'ID_Produs',
        'Ordine_Executie',
        'Nume_Proces',
        'Timp_Standard',
        'Pret_Ora_Standard',
        'Masina',
    ];

    protected $casts = [
        'ID_Produs' => 'integer',
        'Ordine_Executie' => 'integer',
        'Timp_Standard' => 'decimal:4',
        'Pret_Ora_Standard' => 'decimal:4',
    ];

    public function produs(): BelongsTo
    {
        return $this->belongsTo(Produs::class, 'ID_Produs', 'ID_Produs');
    }
}
