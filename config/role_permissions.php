<?php

return [
    'tables' => [
        'roluri' => [
            'create' => ['Administrator'],
            'read' => ['Administrator'],
            'update' => ['Administrator'],
            'delete' => ['Administrator'],
        ],
        'utilizatori' => [
            'create' => ['Administrator'],
            'read' => ['Administrator'],
            'update' => ['Administrator'],
            'delete' => ['Administrator'],
        ],
        'comenzi' => [
            'create' => ['Administrator', 'Manager_Comenzi'],
            'read' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'update' => ['Administrator', 'Manager_Comenzi', 'Operator_Productie'],
            'delete' => ['Administrator', 'Manager_Comenzi'],
        ],
        'produse' => [
            'create' => ['Administrator', 'Inginer_Productie'],
            'read' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'update' => ['Administrator', 'Inginer_Productie'],
            'delete' => ['Administrator', 'Inginer_Productie'],
        ],
        'materiale' => [
            'create' => ['Administrator', 'Inginer_Productie'],
            'read' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'update' => ['Administrator', 'Inginer_Productie'],
            'delete' => ['Administrator', 'Inginer_Productie'],
        ],
        'detalii_comanda' => [
            'create' => ['Administrator', 'Manager_Comenzi'],
            'read' => ['Administrator', 'Manager_Comenzi'],
            'update' => ['Administrator', 'Manager_Comenzi'],
            'delete' => ['Administrator', 'Manager_Comenzi'],
        ],
        'retetar' => [
            'create' => ['Administrator', 'Inginer_Productie'],
            'read' => ['Administrator', 'Inginer_Productie'],
            'update' => ['Administrator', 'Inginer_Productie'],
            'delete' => ['Administrator', 'Inginer_Productie'],
        ],
        'pasi_prelucrare' => [
            'create' => ['Administrator', 'Inginer_Productie'],
            'read' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'update' => ['Administrator', 'Inginer_Productie'],
            'delete' => ['Administrator', 'Inginer_Productie'],
        ],
        'productie' => [
            'create' => ['Administrator', 'Manager_Comenzi'],
            'read' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'update' => ['Administrator', 'Manager_Comenzi', 'Operator_Productie'],
            'delete' => ['Administrator', 'Manager_Comenzi'],
        ],
        'executii_operatii' => [
            'create' => ['Administrator', 'Operator_Productie'],
            'read' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'update' => ['Administrator', 'Operator_Productie'],
            'delete' => ['Administrator'],
        ],
        'intrari_materiale' => [
            'create' => ['Administrator', 'Inginer_Productie'],
            'read' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'update' => ['Administrator', 'Inginer_Productie'],
            'delete' => ['Administrator', 'Inginer_Productie'],
        ],
        'consum_materiale' => [
            'create' => ['Administrator', 'Operator_Productie'],
            'read' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'update' => ['Administrator', 'Operator_Productie'],
            'delete' => ['Administrator', 'Operator_Productie'],
        ],
        'receptie' => [
            'create' => ['Administrator', 'Operator_Productie'],
            'read' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'update' => ['Administrator'],
            'delete' => ['Administrator'],
        ],
        'stoc' => [
            'create' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'read' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'update' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'delete' => ['Administrator'],
        ],
        'gestionare_iesiri' => [
            'create' => ['Administrator', 'Manager_Comenzi'],
            'read' => ['Administrator', 'Manager_Comenzi', 'Operator_Productie'],
            'update' => ['Administrator', 'Manager_Comenzi'],
            'delete' => ['Administrator', 'Manager_Comenzi'],
        ],
        'alerte_materiale' => [
            'create' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'],
            'read' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi'],
            'update' => ['Administrator', 'Inginer_Productie', 'Manager_Comenzi'],
            'delete' => ['Administrator'],
        ],
    ],
];
