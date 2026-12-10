<?php

namespace App\Services;

use App\Exceptions\OperatiuneInvalidaException;
use App\Models\Utilizator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

class UtilizatorService
{
    public function creeazaUtilizator(array $date): Utilizator
    {
        return Utilizator::create([
            'ID_Rol' => $date['ID_Rol'],
            'Nume' => $date['Nume'],
            'Email' => strtolower($date['Email']),
            'Parola_Hash' => Hash::make($date['Parola']),
            'Activ' => 1,
        ]);
    }

    public function actualizeazaUtilizator(Utilizator $user, array $date): Utilizator
    {
        $campuri = Arr::only($date, ['ID_Rol', 'Nume', 'Email', 'Activ']);

        if (isset($campuri['Email'])) {
            $campuri['Email'] = strtolower($campuri['Email']);
        }

        if (! empty($date['Parola'])) {
            $campuri['Parola_Hash'] = Hash::make($date['Parola']);
        }

        $user->fill($campuri);
        $user->save();

        return $user;
    }

    public function comutaStareActiv(Utilizator $user, int $adminId): Utilizator
    {
        if ((int) $user->ID_Utilizator === $adminId && (bool) $user->Activ) {
            throw OperatiuneInvalidaException::pentru(
                'Nu iti poti dezactiva propriul cont activ.'
            );
        }

        $user->Activ = ! (bool) $user->Activ;
        $user->save();

        return $user;
    }
}
