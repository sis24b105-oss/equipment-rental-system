-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               13.1.2-MariaDB - MariaDB Server
-- Server OS:                    Win64
-- HeidiSQL Version:             12.21.0.7344
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for equipment_rental_db
CREATE DATABASE IF NOT EXISTS `equipment_rental_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci;
USE `equipment_rental_db`;

-- Dumping structure for table equipment_rental_db.customers
CREATE TABLE IF NOT EXISTS `customers` (
  `customer_id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `nic_number` varchar(20) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `nic_number` (`nic_number`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- Dumping data for table equipment_rental_db.customers: ~4 rows (approximately)
INSERT INTO `customers` (`customer_id`, `full_name`, `nic_number`, `phone`, `created_at`) VALUES
	(1, 'Kamal Perera', '199512345678', '0771234567', '2026-12-09 15:26:34'),
	(2, 'Nimal Silva', '200087654321', '0719876543', '2026-12-09 15:26:34'),
	(3, 'Saman Kumara', '199845612378', '0765544332', '2026-12-09 15:26:34'),
	(4, 'sachintha dilshan', '200115601476', '0764490604', '2026-12-11 15:58:08');

-- Dumping structure for table equipment_rental_db.equipment
CREATE TABLE IF NOT EXISTS `equipment` (
  `equipment_id` int(11) NOT NULL AUTO_INCREMENT,
  `equipment_name` varchar(100) NOT NULL,
  `serial_number` varchar(50) NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL CHECK (`daily_rate` > 0),
  `deposit_amount` decimal(10,2) NOT NULL CHECK (`deposit_amount` >= 0),
  `status` enum('Available','Rented','Damaged') DEFAULT 'Available',
  PRIMARY KEY (`equipment_id`),
  UNIQUE KEY `serial_number` (`serial_number`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- Dumping data for table equipment_rental_db.equipment: ~4 rows (approximately)
INSERT INTO `equipment` (`equipment_id`, `equipment_name`, `serial_number`, `daily_rate`, `deposit_amount`, `status`) VALUES
	(1, 'Sony FX3 Camera', 'SN-CAM-001', 5000.00, 15000.00, 'Available'),
	(2, 'Bosch Rotary Hammer Drill', 'SN-DRL-002', 1500.00, 5000.00, 'Rented'),
	(3, 'JBL PartyBox 310 Speaker', 'SN-SPK-003', 3000.00, 10000.00, 'Available'),
	(4, 'DJI Mavic 3 Drone', 'SN-DRN-004', 7500.00, 25000.00, 'Available');

-- Dumping structure for function equipment_rental_db.fn_calculate_late_fee
DELIMITER //
CREATE FUNCTION `fn_calculate_late_fee`(p_expected_date DATE,
    p_actual_date DATE,
    p_daily_rate DECIMAL(10,2)
) RETURNS decimal(10,2)
    DETERMINISTIC
BEGIN
    DECLARE overdue_days INT DEFAULT 0;
    DECLARE calculated_late_fee DECIMAL(10,2) DEFAULT 0.00;

    IF p_actual_date > p_expected_date THEN
        SET overdue_days = DATEDIFF(p_actual_date, p_expected_date);
        SET calculated_late_fee = overdue_days * (p_daily_rate * 1.5);
    END IF;

    RETURN calculated_late_fee;
END//
DELIMITER ;

-- Dumping structure for table equipment_rental_db.inspections
CREATE TABLE IF NOT EXISTS `inspections` (
  `inspection_id` int(11) NOT NULL AUTO_INCREMENT,
  `rental_id` int(11) NOT NULL,
  `condition_status` enum('Good','Minor_Damage','Major_Damage') NOT NULL,
  `damage_fee` decimal(10,2) DEFAULT 0.00 CHECK (`damage_fee` >= 0),
  `notes` varchar(255) DEFAULT NULL,
  `inspected_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`inspection_id`),
  UNIQUE KEY `rental_id` (`rental_id`),
  CONSTRAINT `1` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`rental_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- Dumping data for table equipment_rental_db.inspections: ~1 rows (approximately)
INSERT INTO `inspections` (`inspection_id`, `rental_id`, `condition_status`, `damage_fee`, `notes`, `inspected_at`) VALUES
	(4, 2, 'Minor_Damage', 1500.00, 'Small scratch on body', '2026-12-09 17:12:17'),
	(6, 3, 'Good', 0.00, 'aye nm muta denne', '2026-12-11 16:02:28'),
	(7, 4, 'Good', 0.00, 'good work', '2026-12-11 16:03:01');

-- Dumping structure for table equipment_rental_db.rentals
CREATE TABLE IF NOT EXISTS `rentals` (
  `rental_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `equipment_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `expected_return_date` date NOT NULL,
  `actual_return_date` date DEFAULT NULL,
  `deposit_held` decimal(10,2) NOT NULL,
  `rental_status` enum('Active','Returned','Settled') DEFAULT 'Active',
  PRIMARY KEY (`rental_id`),
  KEY `customer_id` (`customer_id`),
  KEY `equipment_id` (`equipment_id`),
  CONSTRAINT `1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`),
  CONSTRAINT `2` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`equipment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- Dumping data for table equipment_rental_db.rentals: ~6 rows (approximately)
INSERT INTO `rentals` (`rental_id`, `customer_id`, `equipment_id`, `start_date`, `expected_return_date`, `actual_return_date`, `deposit_held`, `rental_status`) VALUES
	(2, 1, 1, '2026-12-09', '2026-12-12', '2026-12-12', 15000.00, 'Settled'),
	(3, 1, 1, '2026-12-09', '2026-12-11', '2026-12-11', 25000.00, 'Settled'),
	(4, 1, 3, '2026-12-09', '2026-12-25', '2026-12-11', 10000.00, 'Settled'),
	(5, 1, 3, '2026-12-09', '2026-12-25', NULL, 10000.00, 'Active'),
	(6, 1, 3, '2026-12-09', '2026-12-25', NULL, 10000.00, 'Active'),
	(7, 4, 2, '2026-12-11', '2027-01-01', NULL, 5000.00, 'Active');

-- Dumping structure for table equipment_rental_db.settlements
CREATE TABLE IF NOT EXISTS `settlements` (
  `settlement_id` int(11) NOT NULL AUTO_INCREMENT,
  `rental_id` int(11) NOT NULL,
  `total_rental_fee` decimal(10,2) NOT NULL,
  `late_fee` decimal(10,2) DEFAULT 0.00,
  `damage_fee` decimal(10,2) DEFAULT 0.00,
  `deposit_refunded` decimal(10,2) NOT NULL,
  `extra_amount_due` decimal(10,2) DEFAULT 0.00,
  `settled_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`settlement_id`),
  UNIQUE KEY `rental_id` (`rental_id`),
  CONSTRAINT `1` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`rental_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- Dumping data for table equipment_rental_db.settlements: ~3 rows (approximately)
INSERT INTO `settlements` (`settlement_id`, `rental_id`, `total_rental_fee`, `late_fee`, `damage_fee`, `deposit_refunded`, `extra_amount_due`, `settled_at`) VALUES
	(1, 2, 15000.00, 0.00, 1500.00, 0.00, 1500.00, '2026-12-09 17:12:17'),
	(2, 3, 10000.00, 0.00, 0.00, 15000.00, 0.00, '2026-12-11 16:02:28'),
	(3, 4, 48000.00, 0.00, 0.00, 0.00, 38000.00, '2026-12-11 16:03:01');

-- Dumping structure for procedure equipment_rental_db.sp_process_return_and_settle
DELIMITER //
CREATE PROCEDURE `sp_process_return_and_settle`(
    IN p_rental_id INT,
    IN p_actual_return_date DATE,
    IN p_condition_status ENUM('Good', 'Minor_Damage', 'Major_Damage'),
    IN p_damage_fee DECIMAL(10,2),
    IN p_notes VARCHAR(255)
)
BEGIN
    DECLARE v_start_date DATE;
    DECLARE v_expected_date DATE;
    DECLARE v_deposit_held DECIMAL(10,2);
    DECLARE v_daily_rate DECIMAL(10,2);
    DECLARE v_rental_days INT;
    DECLARE v_total_rental_fee DECIMAL(10,2);
    DECLARE v_late_fee DECIMAL(10,2);
    DECLARE v_total_charges DECIMAL(10,2);
    DECLARE v_refund DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_extra_due DECIMAL(10,2) DEFAULT 0.00;

    -- Rollback transaction if any SQL error occurs
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- 1. Fetch active rental and equipment daily rate details
    SELECT r.start_date, r.expected_return_date, r.deposit_held, e.daily_rate
    INTO v_start_date, v_expected_date, v_deposit_held, v_daily_rate
    FROM rentals r
    JOIN equipment e ON r.equipment_id = e.equipment_id
    WHERE r.rental_id = p_rental_id AND r.rental_status = 'Active';

    -- 2. Calculate total rental days (minimum 1 day)
    SET v_rental_days = GREATEST(DATEDIFF(v_expected_date, v_start_date), 1);
    SET v_total_rental_fee = v_rental_days * v_daily_rate;

    -- 3. Calculate late fee using custom function
    SET v_late_fee = fn_calculate_late_fee(v_expected_date, p_actual_return_date, v_daily_rate);

    -- 4. Calculate total charges and compare with deposit held
    SET v_total_charges = v_total_rental_fee + v_late_fee + p_damage_fee;

    IF v_deposit_held >= v_total_charges THEN
        SET v_refund = v_deposit_held - v_total_charges;
        SET v_extra_due = 0.00;
    ELSE
        SET v_refund = 0.00;
        SET v_extra_due = v_total_charges - v_deposit_held;
    END IF;

    -- 5. Update rentals table status
    UPDATE rentals
    SET actual_return_date = p_actual_return_date,
        rental_status = 'Settled'
    WHERE rental_id = p_rental_id;

    -- 6. Insert inspection record (fires trg_after_inspection_insert)
    INSERT INTO inspections (rental_id, condition_status, damage_fee, notes)
    VALUES (p_rental_id, p_condition_status, p_damage_fee, p_notes);

    -- 7. Insert final settlement record
    INSERT INTO settlements (
        rental_id, total_rental_fee, late_fee, damage_fee, deposit_refunded, extra_amount_due
    )
    VALUES (
        p_rental_id, v_total_rental_fee, v_late_fee, p_damage_fee, v_refund, v_extra_due
    );

    COMMIT;
END//
DELIMITER ;

-- Dumping structure for view equipment_rental_db.vw_active_rentals
-- Creating temporary table to overcome VIEW dependency errors
CREATE TABLE `vw_active_rentals` (
	`rental_id` INT(11) NOT NULL,
	`customer_name` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_uca1400_ai_ci',
	`customer_phone` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_uca1400_ai_ci',
	`equipment_name` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_uca1400_ai_ci',
	`serial_number` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_uca1400_ai_ci',
	`start_date` DATE NOT NULL,
	`expected_return_date` DATE NOT NULL,
	`deposit_held` DECIMAL(10,2) NOT NULL
);

-- Dumping structure for view equipment_rental_db.vw_available_equipment
-- Creating temporary table to overcome VIEW dependency errors
CREATE TABLE `vw_available_equipment` (
	`equipment_id` INT(11) NOT NULL,
	`equipment_name` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_uca1400_ai_ci',
	`serial_number` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_uca1400_ai_ci',
	`daily_rate` DECIMAL(10,2) NOT NULL,
	`deposit_amount` DECIMAL(10,2) NOT NULL
);

-- Dumping structure for trigger equipment_rental_db.trg_after_inspection_insert
SET @OLDTMP_SQL_MODE=@@SQL_MODE, SQL_MODE='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION';
DELIMITER //
CREATE TRIGGER trg_after_inspection_insert
AFTER INSERT ON inspections
FOR EACH ROW
BEGIN
    DECLARE eq_id INT;
    
    -- Retrieve the equipment_id associated with the rental_id
    SELECT equipment_id INTO eq_id 
    FROM rentals 
    WHERE rental_id = NEW.rental_id;

    -- Update equipment status to 'Available' if good, otherwise 'Damaged'
    IF NEW.condition_status = 'Good' THEN
        UPDATE equipment SET status = 'Available' WHERE equipment_id = eq_id;
    ELSE
        UPDATE equipment SET status = 'Damaged' WHERE equipment_id = eq_id;
    END IF;
END//
DELIMITER ;
SET SQL_MODE=@OLDTMP_SQL_MODE;

-- Dumping structure for trigger equipment_rental_db.trg_after_rental_insert
SET @OLDTMP_SQL_MODE=@@SQL_MODE, SQL_MODE='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION';
DELIMITER //
CREATE TRIGGER trg_after_rental_insert
AFTER INSERT ON rentals
FOR EACH ROW
BEGIN
    UPDATE equipment 
    SET status = 'Rented' 
    WHERE equipment_id = NEW.equipment_id;
END//
DELIMITER ;
SET SQL_MODE=@OLDTMP_SQL_MODE;

-- Removing temporary table and create final VIEW structure
DROP TABLE IF EXISTS `vw_active_rentals`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `vw_active_rentals` AS SELECT 
    r.rental_id,
    c.full_name AS customer_name,
    c.phone AS customer_phone,
    e.equipment_name,
    e.serial_number,
    r.start_date,
    r.expected_return_date,
    r.deposit_held
FROM rentals r
JOIN customers c ON r.customer_id = c.customer_id
JOIN equipment e ON r.equipment_id = e.equipment_id
WHERE r.rental_status = 'Active' 
;

-- Removing temporary table and create final VIEW structure
DROP TABLE IF EXISTS `vw_available_equipment`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `vw_available_equipment` AS SELECT 
    equipment_id,
    equipment_name,
    serial_number,
    daily_rate,
    deposit_amount
FROM equipment
WHERE status = 'Available' 
;

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
