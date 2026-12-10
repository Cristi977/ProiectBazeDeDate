<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Utilizator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UtilizatorSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->utilizatori() as $email => $date) {
            $rol = Rol::where('Nume', $date['rol'])->firstOrFail();

            Utilizator::updateOrCreate(
                ['Email' => $email],
                [
                    'ID_Rol' => $rol->ID_Rol,
                    'Nume' => $date['nume'],
                    'Parola_Hash' => Hash::make('Parola123!'),
                    'Activ' => 1,
                ]
            );
        }
    }

    protected function utilizatori(): array
    {
        return [
            'admin@mes.local' => ['nume' => 'Andrei Popescu', 'rol' => 'Administrator'],
            'inginer@mes.local' => ['nume' => 'Radu Ionescu', 'rol' => 'Inginer_Productie'],
            'manager@mes.local' => ['nume' => 'Elena Popa', 'rol' => 'Manager_Comenzi'],
            'operator@mes.local' => ['nume' => 'Mihai Vlad', 'rol' => 'Operator_Productie'],
        ];
    }
}
