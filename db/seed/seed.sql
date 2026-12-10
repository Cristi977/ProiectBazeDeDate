-- Seed data for `sistem_productie`.
-- Mirrors database/seeders/{Rol,Utilizator,Catalog,Comenzi}Seeder.php.
-- Safe to run repeatedly: natural keys and NOT EXISTS guards prevent duplicates.

USE `sistem_productie`;

SET NAMES utf8mb4;

-- 1. Roles
INSERT INTO `roluri` (`Nume`, `Descriere`) VALUES
    ('Administrator', 'Administrare utilizatori si roluri'),
    ('Inginer_Productie', 'Catalog tehnologic, retetare si pasi'),
    ('Manager_Comenzi', 'Comenzi, productie si livrari'),
    ('Operator_Productie', 'Executie operatii si receptie')
ON DUPLICATE KEY UPDATE `Descriere` = VALUES(`Descriere`);

-- 2. Test users (password: Parola123!)
INSERT INTO `utilizatori` (`ID_Rol`, `Nume`, `Email`, `Parola_Hash`, `Activ`)
SELECT `ID_Rol`, 'Andrei Popescu', 'admin@mes.local',
       '$2y$12$liVVtBTRt7tP5ps.lVjo2.LP9mRIUqjw4Ny/s/CIZLqTrcAc5WZmG', 1
FROM `roluri` WHERE `Nume` = 'Administrator'
ON DUPLICATE KEY UPDATE
    `ID_Rol` = VALUES(`ID_Rol`),
    `Nume` = VALUES(`Nume`),
    `Parola_Hash` = VALUES(`Parola_Hash`),
    `Activ` = VALUES(`Activ`);

INSERT INTO `utilizatori` (`ID_Rol`, `Nume`, `Email`, `Parola_Hash`, `Activ`)
SELECT `ID_Rol`, 'Radu Ionescu', 'inginer@mes.local',
       '$2y$12$liVVtBTRt7tP5ps.lVjo2.LP9mRIUqjw4Ny/s/CIZLqTrcAc5WZmG', 1
FROM `roluri` WHERE `Nume` = 'Inginer_Productie'
ON DUPLICATE KEY UPDATE
    `ID_Rol` = VALUES(`ID_Rol`),
    `Nume` = VALUES(`Nume`),
    `Parola_Hash` = VALUES(`Parola_Hash`),
    `Activ` = VALUES(`Activ`);

INSERT INTO `utilizatori` (`ID_Rol`, `Nume`, `Email`, `Parola_Hash`, `Activ`)
SELECT `ID_Rol`, 'Elena Popa', 'manager@mes.local',
       '$2y$12$liVVtBTRt7tP5ps.lVjo2.LP9mRIUqjw4Ny/s/CIZLqTrcAc5WZmG', 1
FROM `roluri` WHERE `Nume` = 'Manager_Comenzi'
ON DUPLICATE KEY UPDATE
    `ID_Rol` = VALUES(`ID_Rol`),
    `Nume` = VALUES(`Nume`),
    `Parola_Hash` = VALUES(`Parola_Hash`),
    `Activ` = VALUES(`Activ`);

INSERT INTO `utilizatori` (`ID_Rol`, `Nume`, `Email`, `Parola_Hash`, `Activ`)
SELECT `ID_Rol`, 'Mihai Vlad', 'operator@mes.local',
       '$2y$12$liVVtBTRt7tP5ps.lVjo2.LP9mRIUqjw4Ny/s/CIZLqTrcAc5WZmG', 1
FROM `roluri` WHERE `Nume` = 'Operator_Productie'
ON DUPLICATE KEY UPDATE
    `ID_Rol` = VALUES(`ID_Rol`),
    `Nume` = VALUES(`Nume`),
    `Parola_Hash` = VALUES(`Parola_Hash`),
    `Activ` = VALUES(`Activ`);

-- 3. Material catalog
INSERT INTO `materiale` (`Cod_Material`, `Nume`, `Unitate_Masura`, `Prag_Minim`, `Activ`) VALUES
    ('MAT-001', 'Otel S235', 'kg', 5.0000, 1),
    ('MAT-002', 'Aluminiu 6061', 'kg', 3.0000, 1),
    ('MAT-003', 'Emulsie CNC', 'litri', 2.0000, 1)
ON DUPLICATE KEY UPDATE
    `Nume` = VALUES(`Nume`),
    `Unitate_Masura` = VALUES(`Unitate_Masura`),
    `Prag_Minim` = VALUES(`Prag_Minim`),
    `Activ` = VALUES(`Activ`);

-- 4. Incoming material lots (multiple lots per material)
INSERT INTO `intrari_materiale`
    (`ID_Material`, `ID_Utilizator`, `Data_Intrare`, `Furnizor`, `Document_Intrare`, `Cantitate`, `Cost_Unitar`)
SELECT m.`ID_Material`, u.`ID_Utilizator`, DATE_SUB(NOW(), INTERVAL 10 DAY), 'Sidex', 'LOT-OTEL-A', 20.0000, 12.5000
FROM `materiale` m, `utilizatori` u
WHERE m.`Cod_Material` = 'MAT-001' AND u.`Email` = 'inginer@mes.local'
  AND NOT EXISTS (SELECT 1 FROM `intrari_materiale` i WHERE i.`Document_Intrare` = 'LOT-OTEL-A');

INSERT INTO `intrari_materiale`
    (`ID_Material`, `ID_Utilizator`, `Data_Intrare`, `Furnizor`, `Document_Intrare`, `Cantitate`, `Cost_Unitar`)
SELECT m.`ID_Material`, u.`ID_Utilizator`, DATE_SUB(NOW(), INTERVAL 7 DAY), 'Sidex', 'LOT-OTEL-B', 15.0000, 12.8000
FROM `materiale` m, `utilizatori` u
WHERE m.`Cod_Material` = 'MAT-001' AND u.`Email` = 'inginer@mes.local'
  AND NOT EXISTS (SELECT 1 FROM `intrari_materiale` i WHERE i.`Document_Intrare` = 'LOT-OTEL-B');

INSERT INTO `intrari_materiale`
    (`ID_Material`, `ID_Utilizator`, `Data_Intrare`, `Furnizor`, `Document_Intrare`, `Cantitate`, `Cost_Unitar`)
SELECT m.`ID_Material`, u.`ID_Utilizator`, DATE_SUB(NOW(), INTERVAL 8 DAY), 'Alro', 'LOT-AL-A', 10.0000, 22.0000
FROM `materiale` m, `utilizatori` u
WHERE m.`Cod_Material` = 'MAT-002' AND u.`Email` = 'inginer@mes.local'
  AND NOT EXISTS (SELECT 1 FROM `intrari_materiale` i WHERE i.`Document_Intrare` = 'LOT-AL-A');

INSERT INTO `intrari_materiale`
    (`ID_Material`, `ID_Utilizator`, `Data_Intrare`, `Furnizor`, `Document_Intrare`, `Cantitate`, `Cost_Unitar`)
SELECT m.`ID_Material`, u.`ID_Utilizator`, DATE_SUB(NOW(), INTERVAL 5 DAY), 'Alro', 'LOT-AL-B', 8.0000, 22.5000
FROM `materiale` m, `utilizatori` u
WHERE m.`Cod_Material` = 'MAT-002' AND u.`Email` = 'inginer@mes.local'
  AND NOT EXISTS (SELECT 1 FROM `intrari_materiale` i WHERE i.`Document_Intrare` = 'LOT-AL-B');

INSERT INTO `intrari_materiale`
    (`ID_Material`, `ID_Utilizator`, `Data_Intrare`, `Furnizor`, `Document_Intrare`, `Cantitate`, `Cost_Unitar`)
SELECT m.`ID_Material`, u.`ID_Utilizator`, DATE_SUB(NOW(), INTERVAL 3 DAY), 'Lubrico', 'LOT-EM-A', 4.0000, 18.0000
FROM `materiale` m, `utilizatori` u
WHERE m.`Cod_Material` = 'MAT-003' AND u.`Email` = 'inginer@mes.local'
  AND NOT EXISTS (SELECT 1 FROM `intrari_materiale` i WHERE i.`Document_Intrare` = 'LOT-EM-A');

-- 5. Products
INSERT INTO `produse` (`ID_Inginer`, `Cod_Produs`, `Nume`, `Pret_Unitate`, `Activ`)
SELECT `ID_Utilizator`, 'PRD-001', 'Flansa CNC', 150.0000, 1
FROM `utilizatori` WHERE `Email` = 'inginer@mes.local'
ON DUPLICATE KEY UPDATE
    `ID_Inginer` = VALUES(`ID_Inginer`),
    `Nume` = VALUES(`Nume`),
    `Pret_Unitate` = VALUES(`Pret_Unitate`),
    `Activ` = VALUES(`Activ`);

INSERT INTO `produse` (`ID_Inginer`, `Cod_Produs`, `Nume`, `Pret_Unitate`, `Activ`)
SELECT `ID_Utilizator`, 'PRD-002', 'Ax Pinion', 220.0000, 1
FROM `utilizatori` WHERE `Email` = 'inginer@mes.local'
ON DUPLICATE KEY UPDATE
    `ID_Inginer` = VALUES(`ID_Inginer`),
    `Nume` = VALUES(`Nume`),
    `Pret_Unitate` = VALUES(`Pret_Unitate`),
    `Activ` = VALUES(`Activ`);

-- 6. Bills of materials
INSERT INTO `retetar` (`ID_Produs`, `ID_Material`, `Cantitate_Standard`)
SELECT p.`ID_Produs`, m.`ID_Material`, 2.5000
FROM `produse` p, `materiale` m
WHERE p.`Cod_Produs` = 'PRD-001' AND m.`Cod_Material` = 'MAT-001'
ON DUPLICATE KEY UPDATE `Cantitate_Standard` = VALUES(`Cantitate_Standard`);

INSERT INTO `retetar` (`ID_Produs`, `ID_Material`, `Cantitate_Standard`)
SELECT p.`ID_Produs`, m.`ID_Material`, 0.2000
FROM `produse` p, `materiale` m
WHERE p.`Cod_Produs` = 'PRD-001' AND m.`Cod_Material` = 'MAT-003'
ON DUPLICATE KEY UPDATE `Cantitate_Standard` = VALUES(`Cantitate_Standard`);

INSERT INTO `retetar` (`ID_Produs`, `ID_Material`, `Cantitate_Standard`)
SELECT p.`ID_Produs`, m.`ID_Material`, 1.8000
FROM `produse` p, `materiale` m
WHERE p.`Cod_Produs` = 'PRD-002' AND m.`Cod_Material` = 'MAT-002'
ON DUPLICATE KEY UPDATE `Cantitate_Standard` = VALUES(`Cantitate_Standard`);

INSERT INTO `retetar` (`ID_Produs`, `ID_Material`, `Cantitate_Standard`)
SELECT p.`ID_Produs`, m.`ID_Material`, 0.1500
FROM `produse` p, `materiale` m
WHERE p.`Cod_Produs` = 'PRD-002' AND m.`Cod_Material` = 'MAT-003'
ON DUPLICATE KEY UPDATE `Cantitate_Standard` = VALUES(`Cantitate_Standard`);

-- 7. Ordered manufacturing steps
INSERT INTO `pasi_prelucrare`
    (`ID_Produs`, `Ordine_Executie`, `Nume_Proces`, `Timp_Standard`, `Pret_Ora_Standard`, `Masina`)
SELECT `ID_Produs`, 1, 'Debitare', 0.5000, 80.0000, 'CNC-1'
FROM `produse` WHERE `Cod_Produs` = 'PRD-001'
ON DUPLICATE KEY UPDATE
    `Nume_Proces` = VALUES(`Nume_Proces`),
    `Timp_Standard` = VALUES(`Timp_Standard`),
    `Pret_Ora_Standard` = VALUES(`Pret_Ora_Standard`),
    `Masina` = VALUES(`Masina`);

INSERT INTO `pasi_prelucrare`
    (`ID_Produs`, `Ordine_Executie`, `Nume_Proces`, `Timp_Standard`, `Pret_Ora_Standard`, `Masina`)
SELECT `ID_Produs`, 2, 'Strunjire', 1.0000, 120.0000, 'CNC-2'
FROM `produse` WHERE `Cod_Produs` = 'PRD-001'
ON DUPLICATE KEY UPDATE
    `Nume_Proces` = VALUES(`Nume_Proces`),
    `Timp_Standard` = VALUES(`Timp_Standard`),
    `Pret_Ora_Standard` = VALUES(`Pret_Ora_Standard`),
    `Masina` = VALUES(`Masina`);

INSERT INTO `pasi_prelucrare`
    (`ID_Produs`, `Ordine_Executie`, `Nume_Proces`, `Timp_Standard`, `Pret_Ora_Standard`, `Masina`)
SELECT `ID_Produs`, 3, 'Control', 0.2000, 60.0000, 'QC-1'
FROM `produse` WHERE `Cod_Produs` = 'PRD-001'
ON DUPLICATE KEY UPDATE
    `Nume_Proces` = VALUES(`Nume_Proces`),
    `Timp_Standard` = VALUES(`Timp_Standard`),
    `Pret_Ora_Standard` = VALUES(`Pret_Ora_Standard`),
    `Masina` = VALUES(`Masina`);

INSERT INTO `pasi_prelucrare`
    (`ID_Produs`, `Ordine_Executie`, `Nume_Proces`, `Timp_Standard`, `Pret_Ora_Standard`, `Masina`)
SELECT `ID_Produs`, 1, 'Frezare', 0.8000, 110.0000, 'MILL-1'
FROM `produse` WHERE `Cod_Produs` = 'PRD-002'
ON DUPLICATE KEY UPDATE
    `Nume_Proces` = VALUES(`Nume_Proces`),
    `Timp_Standard` = VALUES(`Timp_Standard`),
    `Pret_Ora_Standard` = VALUES(`Pret_Ora_Standard`),
    `Masina` = VALUES(`Masina`);

INSERT INTO `pasi_prelucrare`
    (`ID_Produs`, `Ordine_Executie`, `Nume_Proces`, `Timp_Standard`, `Pret_Ora_Standard`, `Masina`)
SELECT `ID_Produs`, 2, 'Rectificare', 0.6000, 130.0000, 'GRIND-1'
FROM `produse` WHERE `Cod_Produs` = 'PRD-002'
ON DUPLICATE KEY UPDATE
    `Nume_Proces` = VALUES(`Nume_Proces`),
    `Timp_Standard` = VALUES(`Timp_Standard`),
    `Pret_Ora_Standard` = VALUES(`Pret_Ora_Standard`),
    `Masina` = VALUES(`Masina`);

-- 8. Initial product stock (never reset an existing stock row)
INSERT IGNORE INTO `stoc` (`ID_Produs`, `Cantitate`)
SELECT `ID_Produs`, 0 FROM `produse` WHERE `Cod_Produs` IN ('PRD-001', 'PRD-002');

-- 9. Sample orders
INSERT INTO `comenzi` (`ID_Manager`, `Client`, `Data_Inregistrare`, `Termen_Limita`, `Stare`)
SELECT `ID_Utilizator`, 'Client Prelucrare Sud', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'Asteptare'
FROM `utilizatori` WHERE `Email` = 'manager@mes.local'
  AND NOT EXISTS (SELECT 1 FROM `comenzi` c WHERE c.`Client` = 'Client Prelucrare Sud');

INSERT INTO `comenzi` (`ID_Manager`, `Client`, `Data_Inregistrare`, `Termen_Limita`, `Stare`)
SELECT `ID_Utilizator`, 'Client Deficit Nord', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'Asteptare'
FROM `utilizatori` WHERE `Email` = 'manager@mes.local'
  AND NOT EXISTS (SELECT 1 FROM `comenzi` c WHERE c.`Client` = 'Client Deficit Nord');

INSERT INTO `comenzi` (`ID_Manager`, `Client`, `Data_Inregistrare`, `Termen_Limita`, `Stare`)
SELECT `ID_Utilizator`, 'Client Productie Vest', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'Productie'
FROM `utilizatori` WHERE `Email` = 'manager@mes.local'
  AND NOT EXISTS (SELECT 1 FROM `comenzi` c WHERE c.`Client` = 'Client Productie Vest');

UPDATE `comenzi`
SET `ID_Manager` = (SELECT `ID_Utilizator` FROM `utilizatori` WHERE `Email` = 'manager@mes.local'),
    `Data_Inregistrare` = CURDATE(),
    `Termen_Limita` = DATE_ADD(CURDATE(), INTERVAL 10 DAY),
    `Stare` = 'Asteptare'
WHERE `Client` = 'Client Prelucrare Sud';

UPDATE `comenzi`
SET `ID_Manager` = (SELECT `ID_Utilizator` FROM `utilizatori` WHERE `Email` = 'manager@mes.local'),
    `Data_Inregistrare` = CURDATE(),
    `Termen_Limita` = DATE_ADD(CURDATE(), INTERVAL 10 DAY),
    `Stare` = 'Asteptare'
WHERE `Client` = 'Client Deficit Nord';

UPDATE `comenzi`
SET `ID_Manager` = (SELECT `ID_Utilizator` FROM `utilizatori` WHERE `Email` = 'manager@mes.local'),
    `Data_Inregistrare` = CURDATE(),
    `Termen_Limita` = DATE_ADD(CURDATE(), INTERVAL 10 DAY),
    `Stare` = 'Productie'
WHERE `Client` = 'Client Productie Vest';

-- 10. Order lines
INSERT INTO `detalii_comanda` (`ID_Comanda`, `ID_Produs`, `Cantitate_Comandata`, `Pret_Unitate`)
SELECT c.`ID_Comanda`, p.`ID_Produs`, 4, p.`Pret_Unitate`
FROM `comenzi` c, `produse` p
WHERE c.`Client` = 'Client Prelucrare Sud' AND p.`Cod_Produs` = 'PRD-001'
ON DUPLICATE KEY UPDATE
    `Cantitate_Comandata` = VALUES(`Cantitate_Comandata`),
    `Pret_Unitate` = VALUES(`Pret_Unitate`);

INSERT INTO `detalii_comanda` (`ID_Comanda`, `ID_Produs`, `Cantitate_Comandata`, `Pret_Unitate`)
SELECT c.`ID_Comanda`, p.`ID_Produs`, 20, p.`Pret_Unitate`
FROM `comenzi` c, `produse` p
WHERE c.`Client` = 'Client Deficit Nord' AND p.`Cod_Produs` = 'PRD-002'
ON DUPLICATE KEY UPDATE
    `Cantitate_Comandata` = VALUES(`Cantitate_Comandata`),
    `Pret_Unitate` = VALUES(`Pret_Unitate`);

INSERT INTO `detalii_comanda` (`ID_Comanda`, `ID_Produs`, `Cantitate_Comandata`, `Pret_Unitate`)
SELECT c.`ID_Comanda`, p.`ID_Produs`, 3, p.`Pret_Unitate`
FROM `comenzi` c, `produse` p
WHERE c.`Client` = 'Client Productie Vest' AND p.`Cod_Produs` = 'PRD-001'
ON DUPLICATE KEY UPDATE
    `Cantitate_Comandata` = VALUES(`Cantitate_Comandata`),
    `Pret_Unitate` = VALUES(`Pret_Unitate`);

-- 11. Active production lot ready for operator execution
INSERT INTO `productie`
    (`ID_Comanda`, `ID_Produs`, `ID_Pas_Curent`, `Cantitate_Planificata`, `Stare`, `Data_Inceput`, `Data_Finalizare`)
SELECT c.`ID_Comanda`, p.`ID_Produs`, pp.`ID_Pas`, 3, 'In_lucru', NOW(), NULL
FROM `comenzi` c, `produse` p, `pasi_prelucrare` pp
WHERE c.`Client` = 'Client Productie Vest'
  AND p.`Cod_Produs` = 'PRD-001'
  AND pp.`ID_Produs` = p.`ID_Produs`
  AND pp.`Ordine_Executie` = 1
  AND NOT EXISTS (
      SELECT 1 FROM `productie` pr
      WHERE pr.`ID_Comanda` = c.`ID_Comanda` AND pr.`ID_Produs` = p.`ID_Produs`
  );

UPDATE `productie`
SET `ID_Pas_Curent` = (
        SELECT `ID_Pas` FROM `pasi_prelucrare`
        WHERE `ID_Produs` = `productie`.`ID_Produs`
        ORDER BY `Ordine_Executie` LIMIT 1
    ),
    `Cantitate_Planificata` = 3,
    `Stare` = 'In_lucru',
    `Data_Inceput` = NOW(),
    `Data_Finalizare` = NULL
WHERE `ID_Comanda` = (SELECT `ID_Comanda` FROM `comenzi` WHERE `Client` = 'Client Productie Vest')
  AND `ID_Produs` = (SELECT `ID_Produs` FROM `produse` WHERE `Cod_Produs` = 'PRD-001');
