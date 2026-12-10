-- ============================================================================
-- Fisier: db/views/01_views.sql
-- Baza de date: sistem_productie (MES)
-- Scop: Definirea view-urilor SQL pentru raportare stocuri, comenzi,
--       costuri de productie (standard vs. real) si performanta operatori.
-- Compatibil cu MySQL 8.4 (ONLY_FULL_GROUP_BY) si schema alterata.
-- ============================================================================

USE `sistem_productie`;

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. v_stoc_materiale
-- Calculeaza stocul disponibil real al fiecarei materii prime pe baza
-- intrarilor pe loturi (intrari_materiale) minus consumurile raportate
-- (consum_materiale) si compara rezultatul cu pragul minim configurat.
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `v_stoc_materiale` AS
SELECT
    m.`ID_Material`,
    m.`Cod_Material`,
    m.`Nume` AS `Nume_Material`,
    m.`Unitate_Masura`,
    m.`Prag_Minim`,
    m.`Activ`,
    COALESCE(intr.`Total_Intrat`, 0) AS `Total_Intrat`,
    COALESCE(cons.`Total_Consumat`, 0) AS `Total_Consumat`,
    (COALESCE(intr.`Total_Intrat`, 0) - COALESCE(cons.`Total_Consumat`, 0)) AS `Stoc_Disponibil`,
    CASE
        WHEN (COALESCE(intr.`Total_Intrat`, 0) - COALESCE(cons.`Total_Consumat`, 0)) < m.`Prag_Minim`
            THEN 'Sub_Prag'
        ELSE 'OK'
    END AS `Status_Stoc`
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
) cons ON cons.`ID_Material` = m.`ID_Material`;

-- ----------------------------------------------------------------------------
-- 2. v_situatie_comenzi
-- Ofera o imagine consolidata la nivel de linie de comanda: client, manager,
-- termene, produs comandat, valoare linie si stoc finit disponibil.
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `v_situatie_comenzi` AS
SELECT
    c.`ID_Comanda`,
    c.`Client`,
    u.`Nume` AS `Manager_Nume`,
    c.`Data_Inregistrare`,
    c.`Termen_Limita`,
    c.`Stare` AS `Stare_Comanda`,
    p.`ID_Produs`,
    p.`Cod_Produs`,
    p.`Nume` AS `Produs_Nume`,
    dc.`Cantitate_Comandata`,
    dc.`Pret_Unitate`,
    ROUND(dc.`Cantitate_Comandata` * dc.`Pret_Unitate`, 2) AS `Valoare_Linie`,
    COALESCE(s.`Cantitate`, 0) AS `Stoc_Finit_Disponibil`,
    COALESCE(ies.`Cantitate_Livrata`, 0) AS `Cantitate_Livrata`
FROM `comenzi` c
INNER JOIN `utilizatori` u ON u.`ID_Utilizator` = c.`ID_Manager`
INNER JOIN `detalii_comanda` dc ON dc.`ID_Comanda` = c.`ID_Comanda`
INNER JOIN `produse` p ON p.`ID_Produs` = dc.`ID_Produs`
LEFT JOIN `stoc` s ON s.`ID_Produs` = p.`ID_Produs`
LEFT JOIN (
    SELECT
        `ID_Comanda`,
        `ID_Produs`,
        SUM(`Cantitate`) AS `Cantitate_Livrata`
    FROM `gestionare_iesiri`
    GROUP BY `ID_Comanda`, `ID_Produs`
) ies ON ies.`ID_Comanda` = c.`ID_Comanda` AND ies.`ID_Produs` = p.`ID_Produs`;

-- ----------------------------------------------------------------------------
-- 3. v_costuri_productie
-- Compara costurile standard (calculate pe baza retetarului si a pasilor
-- tehnologici) cu costurile reale inregistrate in executii_operatii si
-- consum_materiale pentru fiecare lot de productie.
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `v_costuri_productie` AS
SELECT
    pr.`ID_Productie`,
    pr.`ID_Comanda`,
    c.`Client`,
    pr.`ID_Produs`,
    p.`Cod_Produs`,
    p.`Nume` AS `Produs_Nume`,
    pr.`Cantitate_Planificata`,
    pr.`Stare` AS `Stare_Productie`,
    ROUND(COALESCE(std_mat.`Cost_Unit_Mat_Std`, 0) * pr.`Cantitate_Planificata`, 2) AS `Cost_Standard_Materiale`,
    ROUND(COALESCE(std_man.`Cost_Unit_Man_Std`, 0) * pr.`Cantitate_Planificata`, 2) AS `Cost_Standard_Manopera`,
    ROUND(
        (COALESCE(std_mat.`Cost_Unit_Mat_Std`, 0) + COALESCE(std_man.`Cost_Unit_Man_Std`, 0))
        * pr.`Cantitate_Planificata`,
        2
    ) AS `Cost_Standard_Total`,
    ROUND(COALESCE(real_mat.`Cost_Mat_Real`, 0), 2) AS `Cost_Real_Materiale`,
    ROUND(COALESCE(real_man.`Cost_Man_Real`, 0), 2) AS `Cost_Real_Manopera`,
    ROUND(COALESCE(real_mat.`Cost_Mat_Real`, 0) + COALESCE(real_man.`Cost_Man_Real`, 0), 2) AS `Cost_Real_Total`,
    ROUND(
        (COALESCE(real_mat.`Cost_Mat_Real`, 0) + COALESCE(real_man.`Cost_Man_Real`, 0))
        - ((COALESCE(std_mat.`Cost_Unit_Mat_Std`, 0) + COALESCE(std_man.`Cost_Unit_Man_Std`, 0))
           * pr.`Cantitate_Planificata`),
        2
    ) AS `Abatere_Cost`
FROM `productie` pr
INNER JOIN `comenzi` c ON c.`ID_Comanda` = pr.`ID_Comanda`
INNER JOIN `produse` p ON p.`ID_Produs` = pr.`ID_Produs`
LEFT JOIN (
    SELECT
        r.`ID_Produs`,
        SUM(r.`Cantitate_Standard` * COALESCE(pret_med.`Pret_Mediu`, 0)) AS `Cost_Unit_Mat_Std`
    FROM `retetar` r
    LEFT JOIN (
        SELECT
            `ID_Material`,
            SUM(`Cantitate` * `Cost_Unitar`) / NULLIF(SUM(`Cantitate`), 0) AS `Pret_Mediu`
        FROM `intrari_materiale`
        GROUP BY `ID_Material`
    ) pret_med ON pret_med.`ID_Material` = r.`ID_Material`
    GROUP BY r.`ID_Produs`
) std_mat ON std_mat.`ID_Produs` = pr.`ID_Produs`
LEFT JOIN (
    SELECT
        `ID_Produs`,
        SUM(`Timp_Standard` * `Pret_Ora_Standard`) AS `Cost_Unit_Man_Std`
    FROM `pasi_prelucrare`
    GROUP BY `ID_Produs`
) std_man ON std_man.`ID_Produs` = pr.`ID_Produs`
LEFT JOIN (
    SELECT
        eo.`ID_Productie`,
        SUM(cm.`Cantitate_Consumata` * im.`Cost_Unitar`) AS `Cost_Mat_Real`
    FROM `executii_operatii` eo
    INNER JOIN `consum_materiale` cm ON cm.`ID_Executie` = eo.`ID_Executie`
    INNER JOIN `intrari_materiale` im ON im.`ID_Intrare` = cm.`ID_Intrare`
    GROUP BY eo.`ID_Productie`
) real_mat ON real_mat.`ID_Productie` = pr.`ID_Productie`
LEFT JOIN (
    SELECT
        `ID_Productie`,
        SUM(`Timp_Prelucrare` * `Tarif_Orar_Aplicat`) AS `Cost_Man_Real`
    FROM `executii_operatii`
    GROUP BY `ID_Productie`
) real_man ON real_man.`ID_Productie` = pr.`ID_Productie`;

-- ----------------------------------------------------------------------------
-- 4. v_performanta_operatori
-- Centralizeaza productivitatea si rata de rebuturi pentru fiecare operator
-- de productie pe baza raportarilor din executii_operatii.
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `v_performanta_operatori` AS
SELECT
    u.`ID_Utilizator`,
    u.`Nume` AS `Operator_Nume`,
    u.`Email`,
    COUNT(eo.`ID_Executie`) AS `Total_Operatii_Raportate`,
    ROUND(COALESCE(SUM(eo.`Timp_Prelucrare`), 0), 2) AS `Total_Ore_Lucrate`,
    COALESCE(SUM(eo.`Cantitate_Buna`), 0) AS `Total_Piese_Bune`,
    COALESCE(SUM(eo.`Rebuturi`), 0) AS `Total_Rebuturi`,
    ROUND(
        COALESCE(SUM(eo.`Rebuturi`), 0) * 100.0
        / NULLIF(COALESCE(SUM(eo.`Cantitate_Buna` + eo.`Rebuturi`), 0), 0),
        2
    ) AS `Procent_Rebut`
FROM `utilizatori` u
INNER JOIN `roluri` r ON r.`ID_Rol` = u.`ID_Rol`
LEFT JOIN `executii_operatii` eo ON eo.`ID_Operator` = u.`ID_Utilizator`
WHERE r.`Nume` = 'Operator_Productie'
GROUP BY u.`ID_Utilizator`, u.`Nume`, u.`Email`;
