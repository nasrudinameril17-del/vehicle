CREATE DATABASE IF NOT EXISTS vehicle_rental_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vehicle_rental_db;

CREATE TABLE IF NOT EXISTS rentals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    vehicle_plate VARCHAR(20) NOT NULL,
    rental_start DATE NOT NULL,
    return_date DATE NOT NULL
) ENGINE=InnoDB;

INSERT INTO rentals (customer_name, vehicle_plate, rental_start, return_date)
SELECT * FROM (
    SELECT 'Rashid Macapagal' AS customer_name, 'MDN-4821' AS vehicle_plate, '2026-11-10' AS rental_start, '2026-11-13' AS return_date
    UNION ALL
    SELECT 'Paolo Villanueva', 'COT-7194', '2026-11-15', '2026-11-18'
    UNION ALL
    SELECT 'Amina Mastura', 'BAR-3056', '2026-11-20', '2026-11-24'
) AS seed_rows
WHERE NOT EXISTS (SELECT 1 FROM rentals LIMIT 1);
