-- ============================================================================
-- Fisier: db/procedures/01_procedures_triggers.sql
-- Baza de date: sistem_productie (MES)
-- Scop: Proceduri stocate de analiza si trigger de validare integritate.
-- Nota: Trigger-ul valideaza exclusiv datele la inserare fara a modifica
--       tabelele de stoc, evitand dublarea tranzactiilor din aplicatia Laravel.
-- ============================================================================

USE `sistem_productie`;

SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS `sp_raport_financiar_comanda`;
DROP PROCEDURE IF EXISTS `sp_necesar_aprovizionare_comenzi_active`;
DROP TRIGGER IF EXISTS `trg_validare_termen_comanda`;

DELIMITER //

-- ----------------------------------------------------------------------------
-- 1. Procedura stocata: sp_raport_financiar_comanda
-- Returneaza doua seturi de rezultate pentru o comanda data:
--   Set 1: Antet comanda, valoare totala comandata, cost real de productie
--          si marja bruta estimata.
--   Set 2: Situatia detaliata pe fiecare produs (comandat vs. receptionat
--          vs. livrat).
-- ----------------------------------------------------------------------------
CREATE PROCEDURE `sp_raport_financiar_comanda`(IN `p_id_comanda` INT)
BEGIN
    SELECT
        c.`ID_Comanda`,
        c.`Client`,
        c.`Data_Inregistrare`,
        c.`Termen_Limita`,
        c.`Stare`,
        ROUND(COALESCE(ven.`Valoare_Comanda`, 0), 2) AS `Valoare_Totala_Comanda`,
        ROUND(COALESCE(cst.`Cost_Real_Comanda`, 0), 2) AS `Cost_Real_Productie`,
        ROUND(COALESCE(ven.`Valoare_Comanda`, 0) - COALESCE(cst.`Cost_Real_Comanda`, 0), 2) AS `Marja_Bruta`
    FROM `comenzi` c
    LEFT JOIN (
        SELECT
            `ID_Comanda`,
            SUM(`Cantitate_Comandata` * `Pret_Unitate`) AS `Valoare_Comanda`
        FROM `detalii_comanda`
        WHERE `ID_Comanda` = `p_id_comanda`
        GROUP BY `ID_Comanda`
    ) ven ON ven.`ID_Comanda` = c.`ID_Comanda`
    LEFT JOIN (
        SELECT
            `ID_Comanda`,
            SUM(`Cost_Real_Total`) AS `Cost_Real_Comanda`
        FROM `v_costuri_productie`
        WHERE `ID_Comanda` = `p_id_comanda`
        GROUP BY `ID_Comanda`
    ) cst ON cst.`ID_Comanda` = c.`ID_Comanda`
    WHERE c.`ID_Comanda` = `p_id_comanda`;

    SELECT
        p.`ID_Produs`,
        p.`Cod_Produs`,
        p.`Nume` AS `Produs_Nume`,
        dc.`Cantitate_Comandata`,
        COALESCE(rec.`Cantitate_Receptionata`, 0) AS `Cantitate_Receptionata`,
        COALESCE(ies.`Cantitate_Livrata`, 0) AS `Cantitate_Livrata`
    FROM `detalii_comanda` dc
    INNER JOIN `produse` p ON p.`ID_Produs` = dc.`ID_Produs`
    LEFT JOIN (
        SELECT
            pr.`ID_Produs`,
            SUM(r.`Cantitate`) AS `Cantitate_Receptionata`
        FROM `receptie` r
        INNER JOIN `productie` pr ON pr.`ID_Productie` = r.`ID_Productie`
        WHERE r.`ID_Comanda` = `p_id_comanda`
        GROUP BY pr.`ID_Produs`
    ) rec ON rec.`ID_Produs` = dc.`ID_Produs`
    LEFT JOIN (
        SELECT
            `ID_Produs`,
            SUM(`Cantitate`) AS `Cantitate_Livrata`
        FROM `gestionare_iesiri`
        WHERE `ID_Comanda` = `p_id_comanda`
        GROUP BY `ID_Produs`
    ) ies ON ies.`ID_Produs` = dc.`ID_Produs`
    WHERE dc.`ID_Comanda` = `p_id_comanda`
    ORDER BY p.`Cod_Produs` ASC;
END //

-- ----------------------------------------------------------------------------
-- 2. Procedura stocata: sp_necesar_aprovizionare_comenzi_active
-- Calculeaza necesarul total de materii prime pentru toate comenzile aflate
-- in 'Asteptare' sau 'Productie' si afiseaza materialele cu deficit fata de
-- stocul disponibil curent din v_stoc_materiale.
-- ----------------------------------------------------------------------------
CREATE PROCEDURE `sp_necesar_aprovizionare_comenzi_active`()
BEGIN
    SELECT
        v.`ID_Material`,
        v.`Cod_Material`,
        v.`Nume_Material`,
        v.`Unitate_Masura`,
        ROUND(SUM(dc.`Cantitate_Comandata` * r.`Cantitate_Standard`), 4) AS `Necesar_Total_Comenzi`,
        v.`Stoc_Disponibil`,
        ROUND(SUM(dc.`Cantitate_Comandata` * r.`Cantitate_Standard`) - v.`Stoc_Disponibil`, 4) AS `Deficit_Aprovizionare`
    FROM `comenzi` c
    INNER JOIN `detalii_comanda` dc ON dc.`ID_Comanda` = c.`ID_Comanda`
    INNER JOIN `retetar` r ON r.`ID_Produs` = dc.`ID_Produs`
    INNER JOIN `v_stoc_materiale` v ON v.`ID_Material` = r.`ID_Material`
    WHERE c.`Stare` IN ('Asteptare', 'Productie')
    GROUP BY
        v.`ID_Material`,
        v.`Cod_Material`,
        v.`Nume_Material`,
        v.`Unitate_Masura`,
        v.`Stoc_Disponibil`
    HAVING `Deficit_Aprovizionare` > 0
    ORDER BY `Deficit_Aprovizionare` DESC;
END //

-- ----------------------------------------------------------------------------
-- 3. Trigger: trg_validare_termen_comanda
-- Verifica inainte de inserarea unei comenzi ca numele clientului nu este gol
-- si ca termenul limita este cel putin egal cu data inregistrarii.
-- ----------------------------------------------------------------------------
CREATE TRIGGER `trg_validare_termen_comanda`
BEFORE INSERT ON `comenzi`
FOR EACH ROW
BEGIN
    IF TRIM(NEW.`Client`) = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Numele clientului nu poate fi gol.';
    END IF;

    IF NEW.`Termen_Limita` < NEW.`Data_Inregistrare` THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Termenul limita nu poate fi anterior datei inregistrarii comenzii.';
    END IF;
END //

DELIMITER ;
