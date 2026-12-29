USE `grv_db`;

-- Carte de Tunisie : colonnes geographiques (relancable, MariaDB/XAMPP)
ALTER TABLE `doctor_locations`
  ADD COLUMN IF NOT EXISTS `governorate` varchar(50) NULL,
  ADD COLUMN IF NOT EXISTS `delegation` varchar(100) NULL,
  ADD COLUMN IF NOT EXISTS `phone` varchar(40) NULL,
  ADD COLUMN IF NOT EXISTS `latitude` decimal(9,6) NULL,
  ADD COLUMN IF NOT EXISTS `longitude` decimal(9,6) NULL,
  MODIFY `neighborhood` varchar(100) NOT NULL DEFAULT '',
  MODIFY `x` decimal(6,2) NULL,
  MODIFY `y` decimal(6,2) NULL,
  ADD INDEX IF NOT EXISTS `idx_location_governorate` (`governorate`);
