# EventSpirit – Campus Event Booking System

## 1. Project Description

EventSpirit is a web-based Campus Event Booking System designed to help university students discover upcoming campus events and book seats online.

Visitors can browse public events, students can register and manage their bookings, and administrators can manage events, users, and bookings through an administrator dashboard.

## 2. Project Objectives

- Provide a centralized platform for campus event information.
- Allow students to book event seats online.
- Simplify event and booking management for administrators.
- Prevent overbooking through seat availability validation.
- Provide discounts for students booking multiple seats.
- Provide a user-friendly and responsive web application.

## 3. Technologies Used

### Frontend
- HTML5
- CSS3
- JavaScript
- Bootstrap 5
- AngularJS 1.8.2

### Backend
- PHP
- MySQL
- PDO (PHP Data Objects)

## 4. Main User Roles

### 4.1 Visitor
- Browse upcoming events without logging in.
- Search and filter events.
- View event details.
- Register as a student.
- Login to the system.

### 4.2 Student
- Register and login securely.
- Browse available events.
- Book event seats.
- View personal bookings.
- Update personal profile information.
- Cancel eligible bookings.
- Receive discounts based on the number of seats booked.

### 4.3 Administrator
- Login to the administrator dashboard.
- View dashboard information.
- Add, edit, cancel, and manage events.
- Delete events without booking history.
- View and filter all bookings.
- View registered users.
- Activate and deactivate user accounts.

## 5. Main System Features

- Public event browsing.
- Event search and filtering.
- Event category filtering.
- Event date filtering.
- Free and paid event filtering.
- Event sorting.
- Student registration and authentication.
- Administrator authentication.
- Role-based access control.
- Student profile management.
- Event details management.
- Online seat booking.
- Booking reference generation.
- Student booking management.
- Booking cancellation.
- Automatic discount calculation.
- Seat capacity management.
- Sold-out event handling.
- Administrator dashboard.
- Booking management and filtering.
- Registered user management.
- Responsive user interface.

## 6. Business Rules

### 6.1 Booking Rules
- Only registered and logged-in students can book event seats.
- Students can book between 1 and 6 seats per booking.
- Students cannot make duplicate confirmed bookings for the same event.
- Bookings are allowed only for active and upcoming events.
- The system checks available seats before confirming a booking.
- Requested seats cannot exceed available seats.
- A unique booking reference is generated for each booking.
- Database transactions help prevent overbooking.

### 6.2 Discount Rules

| Number of Seats | Discount |
|---|---:|
| 1–2 | 0% |
| 3–4 | 10% |
| 5–6 | 15% |

Discounts are calculated based on the total ticket price. Free events have a total booking price of LKR 0.

### 6.3 Cancellation Rules
- Students can cancel eligible bookings up to 24 hours before the event.
- Cancelled booking seats are returned to the available seat count.
- When an administrator cancels an event, its confirmed bookings are also cancelled.
- Event capacity cannot be reduced below the number of already booked seats.
- Events with booking history cannot be permanently deleted.

### 6.4 Event Management Rules
- Event details are validated before saving.
- Event dates must be in the future when creating or updating an event.
- Event capacity must be a positive number.
- Event price cannot be negative.
- Only active events are available for public booking.

## 7. Database

**Database Name:** `eventspirit_db`

Main database tables:

- `users` – Stores student and administrator account details.
- `events` – Stores campus event information.
- `bookings` – Stores student booking information.

The system uses MySQL with PDO for database connectivity and prepared statements. Primary keys and foreign key relationships help maintain database integrity.

## 8. Development Tools

- Visual Studio Code
- XAMPP
- Apache Server
- MySQL
- phpMyAdmin
- Git
- GitHub
- Web Browsers

## 9. Project Folder Structure

```text
EventSpirit/
├── admin/
├── api/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── includes/
├── sql/
├── student/
├── config.php
├── config.sample.php
├── index.php
├── login.php
├── logout.php
├── register.php
├── event-details.php
├── booking.php
└── README.md
```

## 10. Installation and Setup

### Requirements
- XAMPP
- Visual Studio Code
- Web Browser

### Step 1 – Copy the Project

Copy the EventSpirit project folder into:

`C:\xampp\htdocs\`

### Step 2 – Start XAMPP

Start Apache and MySQL using XAMPP Control Panel.

### Step 3 – Create the Database

1. Open phpMyAdmin.
2. Create a database named `eventspirit_db`.
3. Select the database.
4. Open the Import tab.
5. Select `sql/eventspirit.sql`.
6. Import the SQL file.

### Step 4 – Configure Database Connection

1. Copy `config.sample.php`.
2. Rename the copied file to `config.php`.
3. Enter the correct local database settings.

Example local settings:

```php
<?php
define("DB_HOST", "localhost");
define("DB_NAME", "eventspirit_db");
define("DB_USER", "root");
define("DB_PASS", "");
```

Update these values according to your local MySQL configuration.

**Important:** Do not upload private database credentials or `config.php` to a public repository.

### Step 5 – Run the Application

Open:

`http://localhost/EventSpirit/`

## 11. Project Scope

The project focuses on:
- Campus event discovery.
- Student registration and authentication.
- Online seat booking.
- Booking management and cancellation.
- Automatic discount calculation.
- Student profile management.
- Administrator event management.
- Administrator booking and user management.

Real payment gateway integration and mobile application development are outside the current project scope.

## 12. Security and Validation

- Password hashing.
- PDO prepared statements.
- Role-based access control.
- CSRF token validation.
- Server-side input validation.
- Client-side validation where appropriate.
- Output escaping.
- Database transactions for booking operations.
- Account status verification.

## 13. Testing Summary

The following tests have been reported as completed:

- Public home page and event browsing.
- Student registration, login, and logout.
- Student dashboard and profile.
- Event details and booking.
- Booking cancellation.
- Administrator dashboard and management features.
- Access control and security checks.
- Responsive user interface.
- No matching events validation.
- Duplicate active booking prevention.
- Maximum booking seat limit.
- Insufficient seat capacity validation.
- Browser compatibility checks using Chrome, Microsoft Edge, and Firefox.

Individual test results are documented separately in the final testing report.

## 14. Project Status

**Development and testing:** Core system implementation and the reported functional testing activities have been completed.

The project is prepared for final demonstration and viva evaluation.

## 15. GitHub Repository

**Repository:** https://github.com/piumibhagya41-git/EventSpirit

The repository contains the EventSpirit project source code and development history.

---

**Project Name:** EventSpirit  
**Project Type:** Campus Event Booking System  
**Project:** Individual Web Application Development Assignment