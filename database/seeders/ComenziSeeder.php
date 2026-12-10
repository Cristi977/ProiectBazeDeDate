<?php

namespace Database\Seeders;

use App\Models\Comanda;
use App\Models\Productie;
use App\Models\Produs;
use App\Models\Utilizator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ComenziSeeder extends Seeder
{
    public function run(): void
    {
        $manager = Utilizator::where('Email', 'manager@mes.local')->firstOrFail();

        foreach ($this->comenzi() as $client => $date) {
            $produs = Produs::where('Cod_Produs', $date['cod'])->firstOrFail();
            $comanda = $this->creeazaComanda($client, $date, $manager);

            $this->creeazaDetaliu($comanda, $produs, (int) $date['cantitate']);

            if ($date['stare'] === 'Productie') {
                $this->creeazaLot($comanda, $produs, (int) $date['cantitate']);
            }
        }
    }

    protected function comenzi(): array
    {
        return [
            'Client Prelucrare Sud' => ['cod' => 'PRD-001', 'cantitate' => 4, 'stare' => 'Asteptare'],
            'Client Deficit Nord' => ['cod' => 'PRD-002', 'cantitate' => 20, 'stare' => 'Asteptare'],
            'Client Productie Vest' => ['cod' => 'PRD-001', 'cantitate' => 3, 'stare' => 'Productie'],
        ];
    }

    protected function creeazaComanda(string $client, array $date, Utilizator $manager): Comanda
    {
        return Comanda::updateOrCreate(
            ['Client' => $client],
            [
                'ID_Manager' => $manager->ID_Utilizator,
                'Data_Inregistrare' => today()->toDateString(),
                'Termen_Limita' => today()->addDays(10)->toDateString(),
                'Stare' => $date['stare'],
            ]
        );
    }

    protected function creeazaDetaliu(Comanda $comanda, Produs $produs, int $cantitate): void
    {
        DB::table('detalii_comanda')->updateOrInsert(
            [
                'ID_Comanda' => $comanda->ID_Comanda,
                'ID_Produs' => $produs->ID_Produs,
            ],
            [
                'Cantitate_Comandata' => $cantitate,
                'Pret_Unitate' => $produs->Pret_Unitate,
            ]
        );
    }

    protected function creeazaLot(Comanda $comanda, Produs $produs, int $cantitate): void
    {
        $pas = DB::table('pasi_prelucrare')
            ->where('ID_Produs', $produs->ID_Produs)
            ->orderBy('Ordine_Executie')
            ->firstOrFail();

        Productie::updateOrCreate(
            [
                'ID_Comanda' => $comanda->ID_Comanda,
                'ID_Produs' => $produs->ID_Produs,
            ],
            [
                'ID_Pas_Curent' => $pas->ID_Pas,
                'Cantitate_Planificata' => $cantitate,
                'Stare' => 'In_lucru',
                'Data_Inceput' => now(),
                'Data_Finalizare' => null,
            ]
        );
    }
}
