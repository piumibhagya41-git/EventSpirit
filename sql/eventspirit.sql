
-- EventSpirit - Campus Event Booking System
-- Database: eventspirit_db
-- Compatible with MariaDB 10.4+

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- -----------------------------------------------------
-- Table: users
-- -----------------------------------------------------

CREATE TABLE `users` (
    `user_id` INT NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',

    PRIMARY KEY (`user_id`),
    UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Table: events
-- -----------------------------------------------------

CREATE TABLE `events` (
    `event_id` INT NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `category` VARCHAR(50) NOT NULL,
    `venue` VARCHAR(100) NOT NULL,
    `event_date` DATETIME NOT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `capacity` INT NOT NULL,
    `status` ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',

    PRIMARY KEY (`event_id`),
    KEY `idx_event_status_date` (`status`, `event_date`),

    CONSTRAINT `chk_event_price`
        CHECK (`price` >= 0),

    CONSTRAINT `chk_event_capacity`
        CHECK (`capacity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Table: bookings
-- -----------------------------------------------------

CREATE TABLE `bookings` (
    `booking_id` INT NOT NULL AUTO_INCREMENT,
    `booking_ref` VARCHAR(20) NOT NULL,
    `user_id` INT NOT NULL,
    `event_id` INT NOT NULL,
    `seats` TINYINT NOT NULL,
    `discount_percent` TINYINT NOT NULL DEFAULT 0,
    `total_amount` DECIMAL(10,2) NOT NULL,
    `status` ENUM('confirmed', 'cancelled') NOT NULL DEFAULT 'confirmed',
    `booked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`booking_id`),
    UNIQUE KEY `booking_ref` (`booking_ref`),
    KEY `fk_booking_user` (`user_id`),
    KEY `fk_booking_event` (`event_id`),
    KEY `idx_booking_event_status` (`event_id`, `status`),
    KEY `idx_booking_user_status` (`user_id`, `status`),

    CONSTRAINT `chk_booking_seats`
        CHECK (`seats` BETWEEN 1 AND 6),

    CONSTRAINT `chk_booking_discount`
        CHECK (`discount_percent` BETWEEN 0 AND 100),

    CONSTRAINT `chk_booking_total`
        CHECK (`total_amount` >= 0),

    CONSTRAINT `fk_booking_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`user_id`),

    CONSTRAINT `fk_booking_event`
        FOREIGN KEY (`event_id`)
        REFERENCES `events` (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Sample Data: users
-- -----------------------------------------------------

INSERT INTO `users`
(`user_id`, `name`, `email`, `password_hash`, `role`, `status`)
VALUES
(1, 'System Administrator', 'admin@eventspirit.test',
'$2y$12$a5HEOAMunANVPDGhgMMCqO1hdliV6pwHmg./FkVb0.2VwoPAVLRJC',
'admin', 'active'),

(2, 'Test Student One', 'student1@eventspirit.test',
'$2y$12$0fUCWY6j8peZFicA7uVX5.9cJM9uu7Ah13NJ/HuHsngwQNHYUkuSi',
'student', 'active'),

(3, 'Test Student Two', 'student2@eventspirit.test',
'$2y$12$0fUCWY6j8peZFicA7uVX5.9cJM9uu7Ah13NJ/HuHsngwQNHYUkuSi',
'student', 'active');

-- -----------------------------------------------------
-- Sample Data: events
-- -----------------------------------------------------

INSERT INTO `events`
(`event_id`, `title`, `description`, `category`, `venue`,
 `event_date`, `price`, `capacity`, `status`)
VALUES
(1, 'Web Development Workshop',
'A practical workshop about web development.',
'Workshop', 'IT Lab 01', '2027-01-15 09:00:00',
1500.00, 40, 'active'),

(2, 'Campus Music Festival',
'An exciting university music festival.',
'Entertainment', 'Main Auditorium', '2027-02-05 17:00:00',
2000.00, 100, 'active'),

(3, 'Career Guidance Seminar',
'A free seminar about career opportunities.',
'Seminar', 'Lecture Hall 02', '2027-03-10 10:00:00',
0.00, 60, 'active');

-- -----------------------------------------------------
-- Sample Data: bookings
-- -----------------------------------------------------

INSERT INTO `bookings`
(`booking_id`, `booking_ref`, `user_id`, `event_id`,
 `seats`, `discount_percent`, `total_amount`, `status`, `booked_at`)
VALUES
(1, 'EVS-2026-0001', 2, 1, 3, 10, 4050.00,
'confirmed', '2026-12-10 21:10:37'),

(2, 'EVS-2026-0002', 3, 2, 2, 0, 4000.00,
'confirmed', '2026-12-10 21:10:37'),

(3, 'EVS-2026-0003', 2, 3, 1, 0, 0.00,
'cancelled', '2026-12-10 21:10:37');

-- -----------------------------------------------------
-- Set AUTO_INCREMENT values
-- -----------------------------------------------------

ALTER TABLE `users` AUTO_INCREMENT = 4;
ALTER TABLE `events` AUTO_INCREMENT = 4;
ALTER TABLE `bookings` AUTO_INCREMENT = 4;
