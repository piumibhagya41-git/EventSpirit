<<<<<<< HEAD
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
- Change account password.
- Cancel eligible bookings.
- Receive discounts based on the number of seats booked.

### 4.3 Administrator
- Login to the administrator dashboard.
- View dashboard information.
- Add new events.
- Edit existing events.
- Cancel events.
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
- The requested seat count cannot exceed available seats.
- Booking information is stored in the database.
- A unique booking reference is generated for each booking.
- Seat availability is updated according to confirmed and cancelled bookings.
- Database transactions are used to help prevent overbooking.

### 6.2 Discount Rules

| Number of Seats | Discount |
|---|---:|
| 1–2 | 0% |
| 3–4 | 10% |
| 5–6 | 15% |

Discounts are calculated based on the total ticket price.

Free events have a total booking price of LKR 0.

### 6.3 Cancellation Rules

- Students can cancel eligible bookings up to 24 hours before the event.
- Cancelled booking seats are returned to the available seat count.
- When an administrator cancels an event, its confirmed bookings are also cancelled.
- Event capacity cannot be reduced below the number of already booked seats.
- Events with booking history cannot be permanently deleted.

### 6.4 Event Management Rules

- Event title, description, category, venue, date, capacity, and price are validated.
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

The system uses MySQL with PDO for database connectivity and prepared statements.

Primary keys and foreign key relationships are used to maintain database integrity.

## 8. Development Tools

- Visual Studio Code
- XAMPP
- Apache Server
- MySQL
- phpMyAdmin
- Git
- GitHub
- Web Browser

## 9. Project Folder Structure

```text
EventSpirit/
│
├── admin/
│   ├── dashboard.php
│   ├── events.php
│   ├── addevent.php
│   ├── editevent.php
│   ├── cancelevent.php
│   ├── deleteevent.php
│   ├── bookings.php
│   └── manage_users.php
│
├── api/
│   └── events.php
│
├── assets/
│   ├── css/
│   ├── js/
│   │   └── events.js
│   └── images/
│
├── includes/
│   ├── db.php
│   ├── auth.php
│   └── rules.php
│
├── sql/
│   └── eventspirit.sql
│
├── student/
│   ├── dashboard.php
│   ├── mybookings.php
│   ├── cancelbooking.php
│   └── profile.php
│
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

Open XAMPP Control Panel and start:

- Apache
- MySQL

### Step 3 – Create the Database

1. Open phpMyAdmin.
2. Create a database named `eventspirit_db` if it does not already exist.
3. Select the database.
4. Open the Import tab.
5. Select `sql/eventspirit.sql`.
6. Import the SQL file.

### Step 4 – Configure Database Connection

1. Open the project folder in Visual Studio Code.
2. Make a copy of `config.sample.php`.
3. Rename the copied file to `config.php`.
4. Open `config.php`.
5. Enter the correct local database settings.

Example local settings:

```php
<?php

define("DB_HOST", "localhost");
define("DB_NAME", "eventspirit_db");
define("DB_USER", "root");
define("DB_PASS", "");

```

Update these values according to your local MySQL configuration.

**Important:** Do not upload your private `config.php` file or database passwords to a public GitHub repository. The sample configuration can be shared without private credentials.

### Step 5 – Run the Application

Open a web browser and enter:

`http://localhost/EventSpirit/`

The EventSpirit application should now open.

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

Online payment processing and mobile application development are outside the current project scope.

## 12. Security and Validation

- Passwords are stored using password hashing.
- PDO prepared statements are used for database operations.
- Role-based access control is implemented.
- CSRF token validation is used for protected form submissions.
- Server-side validation is performed for important user inputs.
- Client-side JavaScript validation is used for supported forms.
- Output escaping is used to help prevent cross-site scripting.
- Booking operations use database transactions.
- Account status is checked for protected access.

## 13. Project Status

**Development Phase – Core system features have been implemented.**

Remaining work:

- Complete the final SRS requirements review.
- Finalize project documentation.
- Finalize Git repository updates.
- Perform complete system testing.
- Verify the system against the original assignment instructions and SRS requirements.

---

**Project Name:** EventSpirit

**Project Type:** Campus Event Booking System

**Project:** Individual Web Application Development Assignment
=======
# EventSpirit
Campus Event Booking System
>>>>>>> origin/main
