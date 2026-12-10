<?php

namespace App\Services;

use App\Models\AlertaMaterial;
use App\Models\Comanda;
use App\Models\Material;
use App\Models\Productie;

class AlertaMaterialService
{
    public function creeazaPentruDeficit(Comanda $comanda, array $deficit): ?AlertaMaterial
    {
        if ($this->existaActiva((int) $comanda->ID_Comanda, (int) $deficit['ID_Material'])) {
            return null;
        }

        return AlertaMaterial::create([
            'ID_Material' => $deficit['ID_Material'],
            'ID_Comanda' => $comanda->ID_Comanda,
            'Data_Generare' => now(),
            'Cantitate_Necesara' => $deficit['Cantitate_Necesara'],
            'Cantitate_Disponibila' => $deficit['Cantitate_Disponibila'],
            'Stare' => 'Activa',
            'Mesaj' => $this->mesajDeficit($deficit),
        ]);
    }

    public function creeazaPentruPrag(Productie $lot, Material $material): ?AlertaMaterial
    {
        if ($this->existaActiva((int) $lot->ID_Comanda, (int) $material->ID_Material)) {
            return null;
        }

        $disponibil = max(0, $material->stocDisponibil());

        return AlertaMaterial::create([
            'ID_Material' => $material->ID_Material,
            'ID_Comanda' => $lot->ID_Comanda,
            'Data_Generare' => now(),
            'Cantitate_Necesara' => $material->Prag_Minim,
            'Cantitate_Disponibila' => $disponibil,
            'Stare' => 'Activa',
            'Mesaj' => $this->mesajPrag($material, $disponibil),
        ]);
    }

    protected function existaActiva(int $idComanda, int $idMaterial): bool
    {
        return AlertaMaterial::where('ID_Comanda', $idComanda)
            ->where('ID_Material', $idMaterial)
            ->where('Stare', 'Activa')
            ->exists();
    }

    protected function mesajDeficit(array $deficit): string
    {
        return sprintf(
            'Stoc insuficient pentru %s: necesar %.4f %s, disponibil %.4f %s.',
            $deficit['Nume'],
            $deficit['Cantitate_Necesara'],
            $deficit['Unitate_Masura'],
            $deficit['Cantitate_Disponibila'],
            $deficit['Unitate_Masura']
        );
    }

    protected function mesajPrag(Material $material, float $disponibil): string
    {
        return sprintf(
            'Stocul pentru %s a scazut sub pragul minim %.4f %s (disponibil %.4f).',
            $material->Nume,
            $material->Prag_Minim,
            $material->Unitate_Masura,
            $disponibil
        );
    }
}
