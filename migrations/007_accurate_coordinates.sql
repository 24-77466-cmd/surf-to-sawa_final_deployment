-- Add accurate WGS84 GPS coordinates (lat, lng) to barangays, cabinets, and customers,
-- and widen region columns so full PSGC region names fit without truncation.

ALTER TABLE `barangays`
    MODIFY COLUMN `region` VARCHAR(100) NOT NULL,
    ADD COLUMN `lat` DOUBLE DEFAULT NULL AFTER `y`,
    ADD COLUMN `lng` DOUBLE DEFAULT NULL AFTER `lat`;

ALTER TABLE `cabinets`
    ADD COLUMN `lat` DOUBLE DEFAULT NULL AFTER `y`,
    ADD COLUMN `lng` DOUBLE DEFAULT NULL AFTER `lat`;

ALTER TABLE `customers`
    MODIFY COLUMN `region` VARCHAR(100) NOT NULL,
    ADD COLUMN `lat` DOUBLE DEFAULT NULL AFTER `y`,
    ADD COLUMN `lng` DOUBLE DEFAULT NULL AFTER `lat`;
