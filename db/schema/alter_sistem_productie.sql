-- One-time schema adjustments for `sistem_productie`.
-- The locked base DDL (`sistem_productie.sql`) is not modified by this file.

USE `sistem_productie`;

SET NAMES utf8mb4;

ALTER TABLE `produse`
    ADD COLUMN `Pret_Unitate` DECIMAL(14,4) NOT NULL DEFAULT 0 AFTER `Nume`,
    ADD CONSTRAINT `chk_produse_pret` CHECK (`Pret_Unitate` >= 0);

ALTER TABLE `receptie`
    DROP FOREIGN KEY `fk_receptie_productie`;

ALTER TABLE `receptie`
    DROP INDEX `idx_receptie_productie`,
    DROP COLUMN `ID_Produs`,
    ADD KEY `idx_receptie_comanda` (`ID_Comanda`),
    ADD CONSTRAINT `fk_receptie_productie`
        FOREIGN KEY (`ID_Productie`)
        REFERENCES `productie` (`ID_Productie`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,
    ADD CONSTRAINT `fk_receptie_comanda`
        FOREIGN KEY (`ID_Comanda`)
        REFERENCES `comenzi` (`ID_Comanda`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT;
