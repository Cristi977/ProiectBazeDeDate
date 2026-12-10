USE `sistem_productie`;

SET NAMES utf8mb4;

-- PAGINA 1: AUTENTIFICARE SI SECURITATE (/login) — Interogarile 01-03 

-- Interogarea 01 [Simpla - SELECT, WHERE, LIMIT]
-- Pagina /login: Cautarea contului dupa adresa de email la autentificare,
-- pentru verificarea ulterioara a parolei criptate (Parola_Hash) si a starii.
SELECT
    `ID_Utilizator`,
    `ID_Rol`,
    `Nume`,
    `Email`,
    `Parola_Hash`,
    `Activ`
FROM `utilizatori`
WHERE `Email` = 'inginer@mes.local'
LIMIT 1;

-- Interogarea 02 [Complexa - INNER JOIN, WHERE]
-- Middleware RBAC (pe toate rutele protejate): Verificarea utilizatorului
-- autentificat, a statusului activ si a numelui exact al rolului asociat.
SELECT
    u.`ID_Utilizator`,
    u.`Nume` AS `Nume_Utilizator`,
    u.`Email`,
    u.`Activ`,
    r.`ID_Rol`,
    r.`Nume` AS `Rol_Sistem`
FROM `utilizatori` u
INNER JOIN `roluri` r ON r.`ID_Rol` = u.`ID_Rol`
WHERE u.`Activ` = 1
ORDER BY r.`ID_Rol` ASC, u.`Nume` ASC;

-- Interogarea 03 [Complexa - LEFT JOIN, GROUP BY, Agregari conditionale]
-- Pagina /login & Securitate: Situatia centralizata a conturilor pe fiecare
-- rol definit in sistem (total conturi, conturi active si conturi blocate).
SELECT
    r.`ID_Rol`,
    r.`Nume` AS `Rol`,
    COUNT(u.`ID_Utilizator`) AS `Total_Utilizatori`,
    COALESCE(SUM(CASE WHEN u.`Activ` = 1 THEN 1 ELSE 0 END), 0) AS `Conturi_Active`,
    COALESCE(SUM(CASE WHEN u.`Activ` = 0 THEN 1 ELSE 0 END), 0) AS `Conturi_Inactive`
FROM `roluri` r
LEFT JOIN `utilizatori` u ON u.`ID_Rol` = r.`ID_Rol`
GROUP BY r.`ID_Rol`, r.`Nume`
ORDER BY r.`ID_Rol` ASC;


-- PAGINA 2: PANOUL ADMINISTRATORULUI (/admin) — Interogarile 04-06

-- Interogarea 04 [Simpla - SELECT, WHERE, ORDER BY]
-- Pagina /admin: Listarea tuturor utilizatorilor activi din sistem, ordonati
-- alfabetic dupa numele afisat in interfata.
SELECT
    `ID_Utilizator`,
    `Nume`,
    `Email`,
    `Data_Creare`
FROM `utilizatori`
WHERE `Activ` = 1
ORDER BY `Nume` ASC;

-- Interogarea 05 [Complexa - INNER JOIN, ORDER BY]
-- Pagina /admin: Afisarea tabelului complet de administrare a utilizatorilor
-- impreuna cu denumirea rolului atribuit si starea curenta a contului.
SELECT
    u.`ID_Utilizator`,
    u.`Nume` AS `Nume_Angajat`,
    u.`Email`,
    r.`Nume` AS `Rol_Atribuit`,
    CASE
        WHEN u.`Activ` = 1 THEN 'Activ'
        ELSE 'Dezactivat'
    END AS `Stare_Cont`,
    u.`Data_Creare`
FROM `utilizatori` u
INNER JOIN `roluri` r ON r.`ID_Rol` = u.`ID_Rol`
ORDER BY u.`Activ` DESC, r.`ID_Rol` ASC, u.`Nume` ASC;

-- Interogarea 06 [DML Tranzactional - INSERT si UPDATE cu ROLLBACK]
-- Pagina /admin: Demonstrarea crearii unui cont nou de operator si a
-- modificarii starii acestuia intr-o tranzactie controlata (anulata prin
-- ROLLBACK pentru a pastra datele initiale intacte).
START TRANSACTION;

INSERT INTO `utilizatori` (`ID_Rol`, `Nume`, `Email`, `Parola_Hash`, `Activ`)
SELECT
    `ID_Rol`,
    'Operator Test Nou',
    'operator.nou@mes.local',
    '$2y$12$ExempluHashBcryptPentruDemonstratieSQL000000000000000',
    1
FROM `roluri`
WHERE `Nume` = 'Operator_Productie'
LIMIT 1;

UPDATE `utilizatori`
SET `Activ` = 0
WHERE `Email` = 'operator.nou@mes.local';

ROLLBACK;


-- PAGINA 3: PANOUL INGINERULUI DE PRODUCTIE (/inginer) — Interogarile 07-11

-- Interogarea 07 [Simpla - SELECT, WHERE, ORDER BY]
-- Pagina /inginer: Listarea produselor active din catalogul tehnologic,
-- ordonate descrescator dupa pretul unitar configurat.
SELECT
    `ID_Produs`,
    `Cod_Produs`,
    `Nume`,
    `Pret_Unitate`
FROM `produse`
WHERE `Activ` = 1
ORDER BY `Pret_Unitate` DESC;

-- Interogarea 08 [Complexa - LEFT JOIN pe subinterogari agregate]
-- Pagina /inginer: Calculul stocului disponibil real pentru fiecare materie
-- prima (intrari pe loturi minus consumuri raportate) si compararea cu
-- pragul minim de siguranta.
SELECT
    m.`ID_Material`,
    m.`Cod_Material`,
    m.`Nume` AS `Materie_Prima`,
    m.`Unitate_Masura`,
    m.`Prag_Minim`,
    COALESCE(intr.`Total_Intrat`, 0) AS `Total_Intrat`,
    COALESCE(cons.`Total_Consumat`, 0) AS `Total_Consumat`,
    (COALESCE(intr.`Total_Intrat`, 0) - COALESCE(cons.`Total_Consumat`, 0)) AS `Stoc_Disponibil`
FROM `materiale` m
LEFT JOIN (
    SELECT
        `ID_Material`,
        SUM(`Cantitate`) AS `Total_Intrat`
    FROM `intrari_materiale`
    GROUP BY `ID_Material`
) intr ON intr.`ID_Material` = m.`ID_Material`
LEFT JOIN (
    SELECT
        im.`ID_Material`,
        SUM(cm.`Cantitate_Consumata`) AS `Total_Consumat`
    FROM `consum_materiale` cm
    INNER JOIN `intrari_materiale` im ON im.`ID_Intrare` = cm.`ID_Intrare`
    GROUP BY im.`ID_Material`
) cons ON cons.`ID_Material` = m.`ID_Material`
WHERE m.`Activ` = 1
ORDER BY m.`Cod_Material` ASC;

-- Interogarea 09 [Complexa - INNER JOIN pe 3 tabele]
-- Pagina /inginer: Afisarea retetarului tehnologic (BOM) pentru fiecare
-- produs activ, incluzand materialele necesare, cantitatea standard si UM.
SELECT
    p.`Cod_Produs`,
    p.`Nume` AS `Produs`,
    m.`Cod_Material`,
    m.`Nume` AS `Material`,
    r.`Cantitate_Standard`,
    m.`Unitate_Masura`
FROM `produse` p
INNER JOIN `retetar` r ON r.`ID_Produs` = p.`ID_Produs`
INNER JOIN `materiale` m ON m.`ID_Material` = r.`ID_Material`
WHERE p.`Activ` = 1
ORDER BY p.`Cod_Produs` ASC, m.`Cod_Material` ASC;

-- Interogarea 10 [Complexa - INNER JOIN, GROUP BY, HAVING, Agregari]
-- Pagina /inginer: Calculul duratei standard totale si al costului standard
-- de manopera pe bucata pentru produsele care au cel putin un pas definit.
SELECT
    p.`ID_Produs`,
    p.`Cod_Produs`,
    p.`Nume` AS `Produs`,
    u.`Nume` AS `Inginer_Creator`,
    COUNT(pp.`ID_Pas`) AS `Numar_Pasi_Tehnologici`,
    ROUND(SUM(pp.`Timp_Standard`), 2) AS `Timp_Standard_Total_Ore`,
    ROUND(SUM(pp.`Timp_Standard` * pp.`Pret_Ora_Standard`), 2) AS `Cost_Standard_Manopera_Unit`
FROM `produse` p
INNER JOIN `utilizatori` u ON u.`ID_Utilizator` = p.`ID_Inginer`
INNER JOIN `pasi_prelucrare` pp ON pp.`ID_Produs` = p.`ID_Produs`
GROUP BY p.`ID_Produs`, p.`Cod_Produs`, p.`Nume`, u.`Nume`
HAVING COUNT(pp.`ID_Pas`) >= 1
ORDER BY `Cost_Standard_Manopera_Unit` DESC;

-- Interogarea 11 [Complexa - Subinterogare cu NOT EXISTS]
-- Pagina /inginer: Identificarea materiilor prime active din nomenclator
-- care nu au fost consumate niciodata in nicio executie de productie.
SELECT
    m.`ID_Material`,
    m.`Cod_Material`,
    m.`Nume` AS `Materie_Prima_Neutilizata`,
    m.`Unitate_Masura`,
    m.`Prag_Minim`
FROM `materiale` m
WHERE m.`Activ` = 1
  AND NOT EXISTS (
      SELECT 1
      FROM `consum_materiale` cm
      INNER JOIN `intrari_materiale` im ON im.`ID_Intrare` = cm.`ID_Intrare`
      WHERE im.`ID_Material` = m.`ID_Material`
  )
ORDER BY m.`Cod_Material` ASC;

-- PAGINA 4: PANOUL MANAGERULUI DE COMENZI (/manager) — Interogarile 12-16

-- Interogarea 12 [Simpla - SELECT, WHERE IN, ORDER BY]
-- Pagina /manager: Afisarea comenzilor active (in asteptare sau in productie),
-- ordonate crescator dupa termenul limita de livrare catre client.
SELECT
    `ID_Comanda`,
    `Client`,
    `Data_Inregistrare`,
    `Termen_Limita`,
    `Stare`
FROM `comenzi`
WHERE `Stare` IN ('Asteptare', 'Productie')
ORDER BY `Termen_Limita` ASC;

-- Interogarea 13 [Complexa - INNER JOIN pe 4 tabele + LEFT JOIN]
-- Pagina /manager: Situatia detaliata a liniilor de comanda impreuna cu
-- managerul responsabil, valoarea liniei si stocul finit disponibil in
-- depozit pentru pregatirea livrarii.
SELECT
    c.`ID_Comanda`,
    c.`Client`,
    u.`Nume` AS `Manager_Responsabil`,
    c.`Stare` AS `Stare_Comanda`,
    p.`Cod_Produs`,
    p.`Nume` AS `Produs`,
    dc.`Cantitate_Comandata`,
    dc.`Pret_Unitate`,
    ROUND(dc.`Cantitate_Comandata` * dc.`Pret_Unitate`, 2) AS `Valoare_Linie`,
    COALESCE(s.`Cantitate`, 0) AS `Stoc_Finit_Disponibil`
FROM `comenzi` c
INNER JOIN `utilizatori` u ON u.`ID_Utilizator` = c.`ID_Manager`
INNER JOIN `detalii_comanda` dc ON dc.`ID_Comanda` = c.`ID_Comanda`
INNER JOIN `produse` p ON p.`ID_Produs` = dc.`ID_Produs`
LEFT JOIN `stoc` s ON s.`ID_Produs` = p.`ID_Produs`
ORDER BY c.`ID_Comanda` DESC, p.`Cod_Produs` ASC;

-- Interogarea 14 [Complexa - INNER JOIN, GROUP BY, HAVING, Agregari]
-- Pagina /manager: Topul clientilor dupa valoarea totala a comenzilor
-- neanulate, filtrand clientii cu comenzi cumulate de peste 500 RON.
SELECT
    c.`Client`,
    COUNT(DISTINCT c.`ID_Comanda`) AS `Numar_Comenzi`,
    SUM(dc.`Cantitate_Comandata`) AS `Total_Bucati_Comandate`,
    ROUND(SUM(dc.`Cantitate_Comandata` * dc.`Pret_Unitate`), 2) AS `Valoare_Totala_RON`
FROM `comenzi` c
INNER JOIN `detalii_comanda` dc ON dc.`ID_Comanda` = c.`ID_Comanda`
WHERE c.`Stare` <> 'Anulata'
GROUP BY c.`Client`
HAVING `Valoare_Totala_RON` > 500
ORDER BY `Valoare_Totala_RON` DESC;

-- Interogarea 15 [Complexa - Subinterogare corelata cu EXISTS]
-- Pagina /manager: Identificarea comenzilor care au cel putin o alerta
-- activa de deficit de materie prima inregistrata la lansarea in productie.
SELECT
    c.`ID_Comanda`,
    c.`Client`,
    c.`Data_Inregistrare`,
    c.`Termen_Limita`,
    c.`Stare`
FROM `comenzi` c
WHERE EXISTS (
    SELECT 1
    FROM `alerte_materiale` am
    WHERE am.`ID_Comanda` = c.`ID_Comanda`
      AND am.`Stare` = 'Activa'
)
ORDER BY c.`Termen_Limita` ASC;

-- Interogarea 16 [Complexa - Window Functions: DENSE_RANK si SUM OVER]
-- Pagina /manager: Clasamentul produselor dupa volumul total comandat si
-- ponderea procentuala a fiecarui produs in totalul vanzarilor.
SELECT
    p.`ID_Produs`,
    p.`Cod_Produs`,
    p.`Nume` AS `Produs`,
    SUM(dc.`Cantitate_Comandata`) AS `Cantitate_Totala_Comandata`,
    DENSE_RANK() OVER (ORDER BY SUM(dc.`Cantitate_Comandata`) DESC) AS `Loc_Clasament`,
    ROUND(
        SUM(dc.`Cantitate_Comandata`) * 100.0
        / NULLIF(SUM(SUM(dc.`Cantitate_Comandata`)) OVER (), 0),
        2
    ) AS `Pondere_Vanzari_Procent`
FROM `produse` p
INNER JOIN `detalii_comanda` dc ON dc.`ID_Produs` = p.`ID_Produs`
INNER JOIN `comenzi` c ON c.`ID_Comanda` = dc.`ID_Comanda`
WHERE c.`Stare` <> 'Anulata'
GROUP BY p.`ID_Produs`, p.`Cod_Produs`, p.`Nume`
ORDER BY `Loc_Clasament` ASC, p.`Cod_Produs` ASC;

-- PAGINA 5: PANOUL OPERATORULUI DE PRODUCTIE (/operator) — Interogarile 17-20

-- Interogarea 17 [Simpla - SELECT, WHERE, ORDER BY]
-- Pagina /operator: Listarea loturilor de productie aflate curent in lucru
-- in sectie, ordonate cronologic dupa data lansarii in executie.
SELECT
    `ID_Productie`,
    `ID_Comanda`,
    `ID_Produs`,
    `ID_Pas_Curent`,
    `Cantitate_Planificata`,
    `Data_Start`,
    `Stare`
FROM `productie`
WHERE `Stare` = 'In_Lucru'
ORDER BY `Data_Start` ASC;

-- Interogarea 18 [Complexa - CTE (Common Table Expression)]
-- Pagina /operator: Calculul soldului disponibil ramas pe fiecare lot de
-- intrare materie prima (intrari_materiale), afisand doar loturile cu sold
-- pozitiv disponibile pentru selectie in formularul de executie.
WITH `LoturiMaterialeRamase` AS (
    SELECT
        im.`ID_Intrare`,
        m.`Cod_Material`,
        m.`Nume` AS `Material`,
        m.`Unitate_Masura`,
        im.`Document_Intrare`,
        im.`Data_Intrare`,
        im.`Cantitate` AS `Cantitate_Initiala`,
        COALESCE(SUM(cm.`Cantitate_Consumata`), 0) AS `Cantitate_Consumata`,
        (im.`Cantitate` - COALESCE(SUM(cm.`Cantitate_Consumata`), 0)) AS `Cantitate_Ramasa`
    FROM `intrari_materiale` im
    INNER JOIN `materiale` m ON m.`ID_Material` = im.`ID_Material`
    LEFT JOIN `consum_materiale` cm ON cm.`ID_Intrare` = im.`ID_Intrare`
    GROUP BY
        im.`ID_Intrare`,
        m.`Cod_Material`,
        m.`Nume`,
        m.`Unitate_Masura`,
        im.`Document_Intrare`,
        im.`Data_Intrare`,
        im.`Cantitate`
)
SELECT
    `ID_Intrare`,
    `Cod_Material`,
    `Material`,
    `Document_Intrare`,
    `Data_Intrare`,
    `Cantitate_Ramasa`,
    `Unitate_Masura`
FROM `LoturiMaterialeRamase`
WHERE `Cantitate_Ramasa` > 0
ORDER BY `Cod_Material` ASC, `Data_Intrare` ASC;

-- Interogarea 19 [Complexa - JOIN pe 8 tabele pentru trasabilitate completa]
-- Pagina /operator: Jurnalul complet al operatiilor executate pe utilaje,
-- legand comanda, produsul, operatia, operatorul, piesele bune/rebuturi si
-- lotul exact de materie prima consumat.
SELECT
    eo.`ID_Executie`,
    c.`ID_Comanda`,
    c.`Client`,
    p.`Cod_Produs`,
    pp.`Ordine_Executie`,
    pp.`Nume_Proces`,
    pp.`Masina`,
    u.`Nume` AS `Operator`,
    eo.`Data_Raportare`,
    eo.`Timp_Prelucrare`,
    eo.`Cantitate_Buna`,
    eo.`Rebuturi`,
    m.`Cod_Material`,
    im.`Document_Intrare` AS `Lot_Material`,
    cm.`Cantitate_Consumata`
FROM `executii_operatii` eo
INNER JOIN `productie` pr ON pr.`ID_Productie` = eo.`ID_Productie`
INNER JOIN `comenzi` c ON c.`ID_Comanda` = pr.`ID_Comanda`
INNER JOIN `produse` p ON p.`ID_Produs` = eo.`ID_Produs`
INNER JOIN `pasi_prelucrare` pp ON pp.`ID_Pas` = eo.`ID_Pas`
INNER JOIN `utilizatori` u ON u.`ID_Utilizator` = eo.`ID_Operator`
LEFT JOIN `consum_materiale` cm ON cm.`ID_Executie` = eo.`ID_Executie`
LEFT JOIN `intrari_materiale` im ON im.`ID_Intrare` = cm.`ID_Intrare`
LEFT JOIN `materiale` m ON m.`ID_Material` = im.`ID_Material`
ORDER BY eo.`Data_Raportare` DESC, eo.`ID_Executie` DESC;

-- Interogarea 20 [Complexa - LEFT JOIN, GROUP BY, HAVING pe schema alterata]
-- Pagina /operator: Situatia receptiilor de produse finite pe fiecare lot de
-- productie (cantitate planificata vs. receptionata in magazie), utilizand
-- legatura directa receptie.ID_Productie -> productie.ID_Productie.
SELECT
    pr.`ID_Productie`,
    pr.`ID_Comanda`,
    p.`Cod_Produs`,
    p.`Nume` AS `Produs`,
    pr.`Cantitate_Planificata`,
    COALESCE(SUM(r.`Cantitate`), 0) AS `Total_Receptionat`,
    (pr.`Cantitate_Planificata` - COALESCE(SUM(r.`Cantitate`), 0)) AS `Diferenta_De_Receptionat`
FROM `productie` pr
INNER JOIN `produse` p ON p.`ID_Produs` = pr.`ID_Produs`
LEFT JOIN `receptie` r ON r.`ID_Productie` = pr.`ID_Productie`
GROUP BY
    pr.`ID_Productie`,
    pr.`ID_Comanda`,
    p.`Cod_Produs`,
    p.`Nume`,
    pr.`Cantitate_Planificata`
HAVING `Total_Receptionat` >= 0
ORDER BY pr.`ID_Productie` ASC;