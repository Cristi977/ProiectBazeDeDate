<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->roluri() as $nume => $descriere) {
            Rol::updateOrCreate(
                ['Nume' => $nume],
                ['Descriere' => $descriere]
            );
        }
    }

    protected function roluri(): array
    {
        return [
            'Administrator' => 'Administrare utilizatori si roluri',
            'Inginer_Productie' => 'Catalog tehnologic, retetare si pasi',
            'Manager_Comenzi' => 'Comenzi, productie si livrari',
            'Operator_Productie' => 'Executie operatii si receptie',
        ];
    }
}
