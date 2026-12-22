# EventSpirit – Final System Testing Report

## 1. Project Information

| Item | Details |
|---|---|
| Project Name | EventSpirit |
| Project Type | Campus Event Booking System |
| Testing Type | Functional, Validation, Security, Responsive UI and Browser Compatibility Testing |
| Development Environment | XAMPP, PHP, MySQL |
| Frontend Technologies | HTML, CSS, JavaScript, Bootstrap 5, AngularJS 1.8.2 |
| Testing Status | Testing activities completed and reported as passed |

## 2. Testing Objectives

The main objectives of testing were:

- Verify that the main system features work correctly.
- Check student and administrator authentication.
- Verify event browsing and booking functionality.
- Validate booking rules and seat availability.
- Check booking cancellation.
- Verify administrator management features.
- Check access control and security.
- Evaluate responsive interface behaviour.
- Check browser compatibility.

## 3. Functional Testing Results

The following testing sections were completed and reported as PASS.

| No. | Testing Area | Test Cases | Result |
|---:|---|---:|---|
| 1 | Public Home Page | 8 | PASS |
| 2 | Student Registration | 6 | PASS |
| 3 | Student Login and Logout | 6 | PASS |
| 4 | Student Dashboard | 7 | PASS |
| 5 | Browse Events | 7 | PASS |
| 6 | Event Details | 6 | PASS |
| 7 | Student Booking | 9 | PASS |
| 8 | My Bookings and Cancellation | 8 | PASS |
| 9 | Student Profile | 5 | PASS |
| 10 | Admin Login and Dashboard | 8 | PASS |
| 11 | Admin Event Management | 8 | PASS |
| 12 | Admin Booking Management | 8 | PASS |
| 13 | Admin User Management | 7 | PASS |
| 14 | Access Control and Security | 6 | PASS |
| 15 | Responsive UI Testing | 6 | PASS |
| | **Total** | **105** | **PASS (reported)** |

## 4. Additional SRS Validation Tests

| Test ID | Test Description | Expected Result | Actual Result |
|---|---|---|---|
| TC-7 | Search for events that do not exist | Display "No events found" | PASS |
| TC-16 | Attempt a duplicate active booking | Reject the duplicate booking | PASS |
| TC-17 | Attempt to book more than 6 seats | Reject the booking | PASS |
| TC-18 | Attempt to book more seats than available | Reject the booking | PASS |
| TC-19 | Test eligible booking cancellation | Allow cancellation according to the 24-hour rule | Reported complete; final status confirmation pending |

### Validation Messages Observed

- `No events found`
- `You already have a confirmed booking for this event.`
- `You can book a maximum of 6 seats for this event.`

## 5. Browser Compatibility Testing

| Browser | Result |
|---|---|
| Google Chrome | PASS |
| Microsoft Edge | PASS |
| Mozilla Firefox | PASS |

The application was opened and checked using all three browsers.

## 6. Booking Business Rule Verification

The following booking rules were tested:

| Business Rule | Expected Behaviour |
|---|---|
| Minimum booking | 1 seat |
| Maximum booking | 6 seats |
| Duplicate active booking | Not allowed |
| Insufficient capacity | Booking rejected |
| Discount for 1–2 seats | 0% |
| Discount for 3–4 seats | 10% |
| Discount for 5–6 seats | 15% |
| Cancellation | Subject to the 24-hour rule |

## 7. Testing Environment

- Operating System: Windows
- Local Server: XAMPP
- Web Server: Apache
- Database: MySQL
- Database Management: phpMyAdmin
- Code Editor: Visual Studio Code
- Version Control: Git and GitHub

## 8. Conclusion

The EventSpirit Campus Event Booking System has undergone functional, validation, access control, responsive interface and browser compatibility testing.

The reported test results indicate that the main system features operate as expected. Additional SRS validation tests were also performed to verify important booking restrictions, including duplicate booking prevention, maximum seat limits and insufficient capacity handling.

The project is prepared for final demonstration and viva evaluation.

---

**Project Name:** EventSpirit  
**Project Type:** Individual Web Application Development Assignment