-- ============================================================================
-- Fisier: teste/teste_constrangeri.sql
-- Baza de date: sistem_productie (MES)
-- Scop: Verificarea constrangerilor de integritate (PRIMARY KEY, UNIQUE,
--       FOREIGN KEY ON DELETE RESTRICT, CHECK) definite in baza de date.
-- Instructiuni: Rulati fiecare bloc individual in HeidiSQL / MySQL Workbench.
--               Testele negative sunt concepute sa esueze cu codul de eroare
--               MySQL documentat in comentarii.
-- ============================================================================

USE `sistem_productie`;

SET NAMES utf8mb4;

-- ============================================================================
-- TEST 1: Constrangerea UNIQUE (uq_utilizatori_email)
-- Rezultat asteptat: Eroare MySQL 1062 (Duplicate entry ... for key 'uq_utilizatori_email')
-- ============================================================================
INSERT INTO `utilizatori` (`ID_Rol`, `Nume`, `Email`, `Parola_Hash`, `Activ`)
SELECT
    `ID_Rol`,
    'Utilizator Duplicat',
    `Email`,
    `Parola_Hash`,
    1
FROM `utilizatori`
LIMIT 1;

-- ============================================================================
-- TEST 2: Constrangerea UNIQUE (uq_produse_cod)
-- Rezultat asteptat: Eroare MySQL 1062 (Duplicate entry ... for key 'uq_produse_cod')
-- ============================================================================
INSERT INTO `produse` (`ID_Inginer`, `Cod_Produs`, `Nume`, `Pret_Unitate`, `Activ`)
SELECT
    `ID_Inginer`,
    `Cod_Produs`,
    'Produs Cod Duplicat',
    100.0000,
    1
FROM `produse`
LIMIT 1;

-- ============================================================================
-- TEST 3: Constrangerea FOREIGN KEY ON DELETE RESTRICT (fk_utilizatori_rol)
-- Rezultat asteptat: Eroare MySQL 1451 (Cannot delete or update a parent row)
-- ============================================================================
DELETE FROM `roluri`
WHERE `Nume` = 'Administrator';

-- ============================================================================
-- TEST 4: Constrangerea FOREIGN KEY la inserare (fk_detalii_produs)
-- Rezultat asteptat: Eroare MySQL 1452 (Cannot add or update a child row)
-- ============================================================================
INSERT INTO `detalii_comanda` (`ID_Comanda`, `ID_Produs`, `Cantitate_Comandata`, `Pret_Unitate`)
SELECT
    MIN(`ID_Comanda`),
    999999,
    5,
    50.0000
FROM `comenzi`;

-- ============================================================================
-- TEST 5: Constrangerea CHECK pe pretul unitar al produsului (chk_produse_pret)
-- Rezultat asteptat: Eroare MySQL 3819 (Check constraint 'chk_produse_pret' is violated)
-- ============================================================================
INSERT INTO `produse` (`ID_Inginer`, `Cod_Produs`, `Nume`, `Pret_Unitate`, `Activ`)
SELECT
    MIN(`ID_Utilizator`),
    'PRD-ERR-NEG',
    'Produs Pret Negativ',
    -25.0000,
    1
FROM `utilizatori`;

-- ============================================================================
-- TEST 6: Constrangerea CHECK pe cantitatea comandata (chk_detalii_cantitate)
-- Rezultat asteptat: Eroare MySQL 3819 (Check constraint 'chk_detalii_cantitate' is violated)
-- ============================================================================
INSERT INTO `detalii_comanda` (`ID_Comanda`, `ID_Produs`, `Cantitate_Comandata`, `Pret_Unitate`)
SELECT
    (SELECT MIN(`ID_Comanda`) FROM `comenzi`),
    (SELECT MAX(`ID_Produs`) FROM `produse`),
    0,
    100.0000;

-- ============================================================================
-- TEST 7: Constrangerea CHECK / Trigger pe datele comenzii (chk_comenzi_date)
-- Rezultat asteptat: Eroare MySQL 3819 sau SQLSTATE 45000 (Termen_Limita < Data_Inregistrare)
-- ============================================================================
INSERT INTO `comenzi` (`ID_Manager`, `Client`, `Data_Inregistrare`, `Termen_Limita`, `Stare`)
SELECT
    MIN(`ID_Utilizator`),
    'Client Test Data Invalida',
    '2026-12-15',
    '2026-12-10',
    'Asteptare'
FROM `utilizatori`;

-- ============================================================================
-- TEST 8: Constrangerea CHECK pe rebuturi vs. cantitate consumata (chk_consum_rebut)
-- Rezultat asteptat: Eroare MySQL 3819 (Check constraint 'chk_consum_rebut' is violated)
-- ============================================================================
INSERT INTO `consum_materiale` (`ID_Executie`, `ID_Intrare`, `Cantitate_Consumata`, `Cantitate_Rebut`)
SELECT
    (SELECT MIN(`ID_Executie`) FROM `executii_operatii`),
    (SELECT MIN(`ID_Intrare`) FROM `intrari_materiale`),
    2.0000,
    5.0000;

-- ============================================================================
-- TEST 9: Test pozitiv tranzactional (inserare valida + ROLLBACK)
-- Rezultat asteptat: Inserare reusita fara erori, urmata de ROLLBACK curat.
-- ============================================================================
START TRANSACTION;

INSERT INTO `produse` (`ID_Inginer`, `Cod_Produs`, `Nume`, `Pret_Unitate`, `Activ`)
SELECT
    MIN(`ID_Utilizator`),
    'PRD-VALID-999',
    'Produs Test Valid',
    199.9900,
    1
FROM `utilizatori`;

ROLLBACK;
