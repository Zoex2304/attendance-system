# � Attendance Management System

A comprehensive **real-time attendance tracking system** for educational institutions built with **CodeIgniter 3**, **Node.js Socket.IO**, and **MySQL**. This system enables seamless communication between teachers and students, providing automated attendance recording, real-time notifications, and administrative oversight.

---

## 🎯 Project Overview

The Attendance Management System is designed to modernize attendance tracking in educational institutions. It provides:

- **Real-time attendance tracking** via Socket.IO for instant communication
- **Multi-role access control** (Admin, Teachers, Students)
- **Course and schedule management** with flexible scheduling
- **QR code integration** for quick attendance marking
- **Email notifications** for attendance records
- **Dashboard analytics** for attendance insights
- **RESTful API endpoints** for integration with other systems

---

## ✨ Key Features

### 👨‍💼 **Admin Features**
- User account management (create, update, deactivate)
- Role assignment and permission management
- System configuration and settings
- Building, room, and area management
- Program and course management
- View attendance reports and statistics
- Manage teachers, students, and courses

### 👨‍🏫 **Teacher Features**
- View assigned courses and schedules
- Manage course enrollments
- Record attendance for classes
- Generate QR codes for attendance marking
- View attendance statistics and reports
- Communicate with students in real-time
- Receive attendance notifications

### 👨‍🎓 **Student Features**
- View enrolled courses and class schedules
- Mark attendance via QR code
- View personal attendance history and records
- Receive real-time attendance confirmations
- Access course information and schedules
- Real-time notifications about attendance

### ⚙️ **Technical Features**
- Real-time communication using Socket.IO
- HTTPS support with SSL certificates
- Email notifications for attendance records
- QR code generation and scanning
- Modular architecture with MVC pattern
- Database-driven role and permission system
- Activity logging and error tracking

---

## 🛠️ Tech Stack

| Component | Technology |
|-----------|-----------|
| **Backend Framework** | CodeIgniter 3 (PHP 7.3+) |
| **Real-time Server** | Node.js with Socket.IO 4.5+ |
| **Database** | MySQL 8.0+ |
| **Frontend** | Bootstrap 5, jQuery |
| **Authentication** | Session-based + JWT (via Firebase PHP-JWT) |
| **Email Service** | Nodemailer (SMTP) |
| **QR Code Generation** | Endroid QR Code |
| **Security** | HTTPS, CORS, XSS/CSRF Protection |
| **Logging** | Monolog, Winston |

---

## 📦 Dependencies

### PHP Dependencies (Composer)
```json
{
  "vlucas/phpdotenv": "^5.5",
  "firebase/php-jwt": "^6.11",
  "phpoffice/phpspreadsheet": "^4.1",
  "endroid/qr-code": "4.0",
  "guzzlehttp/guzzle": "^7.9",
  "league/oauth2-client": "^2.8",
  "monolog/monolog": "^3.8",
  "ramsey/uuid": "^4.7",
  "phpseclib/phpseclib": "~3.0"
}
```

### Node.js Dependencies
```json
{
  "express": "^4.17.3",
  "socket.io": "^4.5.0",
  "cors": "^2.8.5",
  "nodemailer": "^7.0.4",
  "winston": "^3.17.0",
  "winston-daily-rotate-file": "^5.0.0"
}
```

---

#