<?php

namespace Database\Seeders;

use App\Models\IntrareMaterial;
use App\Models\Material;
use App\Models\Produs;
use App\Models\Stoc;
use App\Models\Utilizator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $inginer = Utilizator::where('Email', 'inginer@mes.local')->firstOrFail();
        $inginerId = (int) $inginer->ID_Utilizator;

        $this->seedMateriale();
        $this->seedIntrari($inginerId);
        $this->seedProduse($inginerId);
        $this->seedRetetar();
        $this->seedPasi();
        $this->seedStoc();
    }

    protected function seedMateriale(): void
    {
        foreach ($this->materiale() as $cod => $date) {
            Material::updateOrCreate(['Cod_Material' => $cod], $date);
        }
    }

    protected function materiale(): array
    {
        return [
            'MAT-001' => ['Nume' => 'Otel S235', 'Unitate_Masura' => 'kg', 'Prag_Minim' => 5, 'Activ' => 1],
            'MAT-002' => ['Nume' => 'Aluminiu 6061', 'Unitate_Masura' => 'kg', 'Prag_Minim' => 3, 'Activ' => 1],
            'MAT-003' => ['Nume' => 'Emulsie CNC', 'Unitate_Masura' => 'litri', 'Prag_Minim' => 2, 'Activ' => 1],
        ];
    }

    protected function seedIntrari(int $inginerId): void
    {
        foreach ($this->intrari() as $document => $date) {
            $material = Material::where('Cod_Material', $date['cod'])->firstOrFail();

            IntrareMaterial::firstOrCreate(
                ['Document_Intrare' => $document],
                [
                    'ID_Material' => $material->ID_Material,
                    'ID_Utilizator' => $inginerId,
                    'Data_Intrare' => now()->subDays($date['zile']),
                    'Furnizor' => $date['furnizor'],
                    'Cantitate' => $date['cantitate'],
                    'Cost_Unitar' => $date['cost'],
                ]
            );
        }
    }

    protected function intrari(): array
    {
        return [
            'LOT-OTEL-A' => ['cod' => 'MAT-001', 'cantitate' => 20, 'cost' => 12.5, 'furnizor' => 'Sidex', 'zile' => 10],
            'LOT-OTEL-B' => ['cod' => 'MAT-001', 'cantitate' => 15, 'cost' => 12.8, 'furnizor' => 'Sidex', 'zile' => 7],
            'LOT-AL-A' => ['cod' => 'MAT-002', 'cantitate' => 10, 'cost' => 22, 'furnizor' => 'Alro', 'zile' => 8],
            'LOT-AL-B' => ['cod' => 'MAT-002', 'cantitate' => 8, 'cost' => 22.5, 'furnizor' => 'Alro', 'zile' => 5],
            'LOT-EM-A' => ['cod' => 'MAT-003', 'cantitate' => 4, 'cost' => 18, 'furnizor' => 'Lubrico', 'zile' => 3],
        ];
    }

    protected function seedProduse(int $inginerId): void
    {
        foreach ($this->produse() as $cod => $date) {
            Produs::updateOrCreate(
                ['Cod_Produs' => $cod],
                [
                    'ID_Inginer' => $inginerId,
                    'Nume' => $date['nume'],
                    'Pret_Unitate' => $date['pret'],
                    'Activ' => 1,
                ]
            );
        }
    }

    protected function produse(): array
    {
        return [
            'PRD-001' => ['nume' => 'Flansa CNC', 'pret' => 150],
            'PRD-002' => ['nume' => 'Ax Pinion', 'pret' => 220],
        ];
    }

    protected function seedRetetar(): void
    {
        foreach ($this->retetar() as $codProdus => $componente) {
            $produs = Produs::where('Cod_Produs', $codProdus)->firstOrFail();

            foreach ($componente as $codMaterial => $cantitate) {
                $material = Material::where('Cod_Material', $codMaterial)->firstOrFail();

                DB::table('retetar')->updateOrInsert(
                    [
                        'ID_Produs' => $produs->ID_Produs,
                        'ID_Material' => $material->ID_Material,
                    ],
                    ['Cantitate_Standard' => $cantitate]
                );
            }
        }
    }

    protected function retetar(): array
    {
        return [
            'PRD-001' => ['MAT-001' => 2.5, 'MAT-003' => 0.2],
            'PRD-002' => ['MAT-002' => 1.8, 'MAT-003' => 0.15],
        ];
    }

    protected function seedPasi(): void
    {
        foreach ($this->pasi() as $codProdus => $pasi) {
            $produs = Produs::where('Cod_Produs', $codProdus)->firstOrFail();

            foreach ($pasi as $ordine => $date) {
                DB::table('pasi_prelucrare')->updateOrInsert(
                    [
                        'ID_Produs' => $produs->ID_Produs,
                        'Ordine_Executie' => $ordine + 1,
                    ],
                    $date
                );
            }
        }
    }

    protected function pasi(): array
    {
        return [
            'PRD-001' => [
                ['Nume_Proces' => 'Debitare', 'Timp_Standard' => 0.5, 'Pret_Ora_Standard' => 80, 'Masina' => 'CNC-1'],
                ['Nume_Proces' => 'Strunjire', 'Timp_Standard' => 1, 'Pret_Ora_Standard' => 120, 'Masina' => 'CNC-2'],
                ['Nume_Proces' => 'Control', 'Timp_Standard' => 0.2, 'Pret_Ora_Standard' => 60, 'Masina' => 'QC-1'],
            ],
            'PRD-002' => [
                ['Nume_Proces' => 'Frezare', 'Timp_Standard' => 0.8, 'Pret_Ora_Standard' => 110, 'Masina' => 'MILL-1'],
                ['Nume_Proces' => 'Rectificare', 'Timp_Standard' => 0.6, 'Pret_Ora_Standard' => 130, 'Masina' => 'GRIND-1'],
            ],
        ];
    }

    protected function seedStoc(): void
    {
        foreach (Produs::all() as $produs) {
            Stoc::firstOrCreate(
                ['ID_Produs' => $produs->ID_Produs],
                ['Cantitate' => 0]
            );
        }
    }
}
