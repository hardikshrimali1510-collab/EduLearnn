
# 🎓 EduLearn – Student Learning Management System

<p align="center">
  <strong>A Comprehensive Online Learning Management Platform</strong>
</p>

<p align="center">
  Manage courses, students, assignments, quizzes, attendance,
  lectures, study materials, and academic performance in one place.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-Backend-777BB4?style=for-the-badge&logo=php&logoColor=white" />
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white" />
  <img src="https://img.shields.io/badge/Bootstrap-5.3.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white" />
  <img src="https://img.shields.io/badge/JavaScript-Frontend-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black" />
  <img src="https://img.shields.io/badge/HTML5-Structure-E34F26?style=for-the-badge&logo=html5&logoColor=white" />
  <img src="https://img.shields.io/badge/CSS3-Styling-1572B6?style=for-the-badge&logo=css3&logoColor=white" />
</p>

---

## 📌 Table of Contents

1. [About the Project](#-about-the-project)
2. [Project Objectives](#-project-objectives)
3. [Problem Statement](#-problem-statement)
4. [Proposed Solution](#-proposed-solution)
5. [Key Features](#-key-features)
6. [User Roles](#-user-roles)
7. [Student Module](#-student-module)
8. [Admin Module](#-admin-module)
9. [Technology Stack](#-technology-stack)
10. [Project Architecture](#-project-architecture)
11. [Project Folder Structure](#-project-folder-structure)
12. [Application Workflow](#-application-workflow)
13. [Database Management](#-database-management)
14. [Installation and Setup](#-installation-and-setup)
15. [Configuration](#-configuration)
16. [Security Features](#-security-features)
17. [User Interface and Design](#-user-interface-and-design)
18. [API Information](#-api-information)
19. [Testing](#-testing)
20. [Troubleshooting](#-troubleshooting)
21. [Future Enhancements](#-future-enhancements)
22. [Contributing](#-contributing)
23. [Author](#-author)
24. [License](#-license)

---

## 📖 About the Project

**EduLearn** is a web-based Student Learning Management System (SLMS) designed to simplify and enhance the digital learning experience for students and educational administrators.

The platform provides a centralized environment where students can access educational resources, enroll in courses, attend live lectures, watch recorded lectures, complete assignments, attempt online quizzes, monitor attendance, and track their academic performance.

EduLearn also provides a dedicated administrative portal that allows administrators to manage students, courses, quizzes, lectures, study materials, and other academic activities.

The main goal of EduLearn is to make education more accessible, organized, interactive, and efficient through a modern digital learning platform.

### 🌟 Project Overview

| Property | Description |
|---|---|
| Project Name | EduLearn |
| Project Type | Web-Based Application |
| Category | Education / E-Learning |
| Application | Student Learning Management System |
| Backend | PHP |
| Frontend | HTML5, CSS3, JavaScript |
| Database | MySQL |
| UI Framework | Bootstrap 5.3.3 |
| Icons | Bootstrap Icons |
| Database Connectivity | PHP PDO |
| Architecture | Client-Server Architecture |
| Repository | GitHub |

---

## 🎯 Project Objectives

The primary objectives of EduLearn are:

- Provide a centralized online learning platform.
- Simplify student registration and authentication.
- Allow students to browse and enroll in courses.
- Provide access to live and recorded lectures.
- Make assignment submission easier.
- Conduct online quizzes and examinations.
- Track student attendance.
- Monitor academic performance and grades.
- Provide administrators with centralized management.
- Improve communication through notifications.
- Provide a responsive and user-friendly interface.
- Reduce manual academic management activities.

---

## ❗ Problem Statement

Traditional educational management often involves multiple disconnected systems for handling courses, assignments, attendance, examinations, and academic records.

This creates several challenges:

- Students may find it difficult to access all learning resources in one place.
- Assignment deadlines and submissions can be difficult to manage.
- Attendance tracking may require manual effort.
- Students may not have centralized access to academic results.
- Administrators need to manage multiple academic activities separately.
- Important announcements and updates can be missed.

EduLearn addresses these challenges through a centralized digital learning management platform.

---

## 💡 Proposed Solution

EduLearn provides an integrated platform that connects students and administrators.

The platform offers:

- Centralized course management.
- Online learning resources.
- Live and recorded lectures.
- Assignment management.
- Online quiz and examination functionality.
- Attendance monitoring.
- Academic performance reports.
- Notifications and announcements.
- Dedicated student and administrator dashboards.

This helps create a more organized and efficient learning environment.

---

## 🚀 Key Features

| Feature | Description |
|---|---|
| Student Registration | Allows new students to create accounts. |
| Student Login | Secure student authentication. |
| Admin Login | Separate administrator authentication. |
| Student Dashboard | Displays important academic information. |
| Course Management | Browse, view, and enroll in courses. |
| Course Progress | Monitor learning progress. |
| Live Lectures | Access scheduled live learning sessions. |
| Recorded Lectures | Watch recorded educational videos. |
| Study Materials | Access educational resources and documents. |
| Assignments | View, submit, and track assignments. |
| Online Quizzes | Attempt online multiple-choice quizzes. |
| Automatic Evaluation | Calculate quiz scores automatically. |
| Attendance Management | Monitor attendance records and percentages. |
| Academic Reports | View grades and academic performance. |
| Notifications | Receive academic announcements and updates. |
| Profile Management | Manage student profile information. |
| Admin Dashboard | Centralized administrative management. |
| Responsive Interface | Adaptable interface for different screen sizes. |
| Theme Switching | Switch between supported light and dark themes. |

---

## 👥 User Roles

EduLearn provides two primary user roles.

### 1. Student

Students use the platform to access educational resources and manage their academic activities.

Student functionalities:

- Create a student account.
- Log in using registered credentials.
- Access a personalized dashboard.
- Browse available courses.
- Enroll in courses.
- View enrolled courses.
- Monitor course progress.
- Attend scheduled live lectures.
- Watch recorded lectures.
- Access study materials.
- View and submit assignments.
- Upload assignment files.
- Attempt online quizzes.
- View quiz results.
- Check attendance records.
- Monitor academic performance.
- Receive notifications.
- Manage profile information.

### 2. Administrator

Administrators manage the learning platform and academic resources.

Administrative functionalities:

- Access the admin login portal.
- View the admin dashboard.
- Manage student records.
- Manage available courses.
- Upload educational resources.
- Create and manage quizzes.
- Manage quiz questions.
- Schedule live lectures.
- Manage academic activities.
- Review student submissions.
- Monitor student performance and attendance.

---

# 🎓 Student Module

The Student Module provides a complete digital learning environment.

### 1. Student Registration

New students can create an account by providing information such as:

- Full Name
- Email Address
- Phone Number
- Gender
- Password
- Confirm Password

Registration functionality includes:

- Required-field validation.
- Email format validation.
- Duplicate email checking.
- Password confirmation.
- Password length validation.
- Student ID generation.

### 2. Student Authentication

The authentication module provides:

- Email and password login.
- Password verification.
- Account verification.
- Session-based authentication.
- Student dashboard redirection.
- Separation of student and administrator sessions.

### 3. Student Dashboard

The dashboard provides an overview of important academic information.

Dashboard information includes:

- Enrolled courses.
- Pending assignments.
- Available quizzes.
- Upcoming lectures.
- Course progress.
- Academic statistics.
- Recent activities.
- Important notifications.

### 4. Course Management

Students can explore and manage their courses.

Functionalities include:

- Browse available courses.
- Search for courses.
- View course details.
- Check course descriptions.
- View course codes.
- Check instructor information.
- View course duration and credits.
- Enroll in available courses.
- Monitor enrollment status.
- Track course progress.

### 5. Live Lectures

The live lecture module helps students participate in scheduled learning sessions.

Features include:

- View scheduled lectures.
- Check lecture topics.
- View lecture timings.
- Check lecture status.
- Access live learning sessions.
- View upcoming lecture information.

### 6. Recorded Lectures

Students can access recorded educational lectures.

Features include:

- Browse recorded lectures.
- View course-related recordings.
- Watch lectures at convenient times.
- Revisit previously covered topics.
- Maintain continuous learning progress.

### 7. Study Materials

The study material module provides access to educational resources.

Supported educational resources may include:

- PDF documents.
- Study notes.
- Course-related documents.
- Educational materials.
- Learning resources.

### 8. Assignment Management

The assignment module helps students manage academic tasks.

Features include:

- View available assignments.
- Read assignment descriptions.
- Check assignment deadlines.
- Download assignment instructions.
- Upload completed assignments.
- Submit assignment files.
- Check submission status.
- View grades and faculty feedback.

Supported upload formats include PDF, DOC, DOCX, and ZIP where permitted by the application.

### 9. Online Quiz and Examination System

EduLearn provides an online assessment system.

Features include:

- View available quizzes.
- Attempt multiple-choice questions.
- Participate in timed quizzes.
- Navigate quiz questions.
- Submit quiz answers.
- Automatic score calculation.
- View quiz percentages.
- Review examination results.

### 10. Attendance Management

Students can monitor their attendance records.

Features include:

- Course-wise attendance.
- Attendance history.
- Attendance percentage.
- Daily attendance information.
- Live lecture attendance records.

### 11. Academic Performance

The academic performance module helps students understand their progress.

Features include:

- Course-wise grades.
- Quiz scores.
- Assignment grades.
- GPA information.
- Academic performance reports.
- Learning progress indicators.
- Visual performance statistics.

### 12. Notifications and Announcements

The notification system helps students remain informed.

Notification categories include:

- Announcements.
- Assignments.
- Quizzes.
- Lectures.
- General alerts.
- Important academic updates.

Students can manage read and unread notifications.

### 13. Profile Management

Students can manage their personal information.

Profile functionality includes:

- View profile details.
- Update personal information.
- Manage profile information.
- Upload and manage profile avatars.

---

# 🛠️ Admin Module

The Admin Module provides centralized control over the learning management platform.

### 1. Admin Authentication

Administrators have a separate login interface.

Features include:

- Admin email authentication.
- Password verification.
- Session management.
- Separate admin access.
- Dashboard redirection.

### 2. Admin Dashboard

The administrator dashboard provides an overview of platform activities.

It includes information related to:

- Registered students.
- Available courses.
- Online quizzes.
- Lectures and study materials.
- Academic activities.

### 3. Student Management

Administrators can access and manage student information.

Functionalities include:

- View registered students.
- Review student records.
- Monitor student information.
- Manage student-related academic activities.

### 4. Course Management

Administrators manage educational courses and their information.

Course-related information includes:

- Course title.
- Course code.
- Course description.
- Instructor information.
- Course duration.
- Course credits.
- Enrollment information.

### 5. Study Material Management

Administrators can manage educational resources.

Features include:

- Upload study materials.
- Manage course-related resources.
- Organize educational documents.
- Provide learning resources to students.

### 6. Quiz Management

The Quiz Builder allows administrators to create and manage assessments.

Features include:

- Create quizzes.
- Configure quiz information.
- Add multiple-choice questions.
- Configure quiz timing.
- Manage quiz questions.
- Review quiz results.

### 7. Live Lecture Management

Administrators can manage lecture information.

Lecture management includes:

- Lecture topics.
- Course association.
- Faculty information.
- Scheduled dates.
- Lecture timing.
- Lecture status.
- Live session information.

---

# 💻 Technology Stack

EduLearn uses modern web development technologies.

## Frontend Technologies

| Technology | Purpose |
|---|---|
| HTML5 | Structure and content of web pages. |
| CSS3 | Styling and visual presentation. |
| JavaScript | Client-side interactions. |
| Bootstrap 5.3.3 | Responsive layouts and UI components. |
| Bootstrap Icons 1.11.3 | Interface icons. |

## Backend Technologies

| Technology | Purpose |
|---|---|
| PHP | Server-side programming. |
| PDO | Database connectivity. |
| MySQL | Relational database management. |

## Development Tools

| Tool | Purpose |
|---|---|
| Visual Studio Code | Code editor. |
| XAMPP | Local development environment. |
| Apache | Web server. |
| phpMyAdmin | Database administration. |
| Git | Version control. |
| GitHub | Source code hosting. |

## External Libraries

The project uses CDN-based libraries.

**Bootstrap CSS**

```html
https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css
```

**Bootstrap JavaScript**

```html
https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js
```

**Bootstrap Icons**

```html
https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css
```

---

# 🏗️ Project Architecture

EduLearn follows a client-server architecture.

### Architecture Overview

```text
                  USER
                    |
                    |
               Web Browser
                    |
                    |
             Frontend Interface
            HTML / CSS / Bootstrap
                 JavaScript
                    |
                    |
               Apache Server
                    |
                    |
                PHP Backend
                    |
          ---------------------
          |                   |
     Student Module       Admin Module
          |                   |
          |                   |
          -------- PDO --------
                    |
                    |
              MySQL Database
                    |
          ---------------------
          |         |         |
       Students   Courses   Assignments
          |         |         |
        Quizzes   Lectures  Attendance
                    |
                    |
            Application Response
                    |
                    |
               Web Browser
```

### Working Process

1. A user opens the EduLearn website.
2. The user selects the Student or Admin portal.
3. The frontend sends information to the PHP backend.
4. PHP processes the request.
5. PDO communicates with the MySQL database.
6. The application validates the user and requested operation.
7. A session is maintained after successful authentication.
8. The appropriate dashboard is displayed.
9. Users perform their academic or administrative activities.
10. Updated information is stored in the database.

---

# 📂 Project Folder Structure

The repository is organized into the following main directories:

```text
EduLearnn/
│
├── admin/
│   ├── dashboard.php
│   ├── manage-students.php
│   ├── live-lectures.php
│   ├── upload-material.php
│   ├── create-quiz.php
│   └── ...
│
├── api/
│   └── quiz.php
│
├── assets/
│   ├── css/
│   │   └── style.css
│   │
│   ├── js/
│   │   ├── main.js
│   │   └── theme.js
│   │
│   └── uploads/
│       ├── avatars/
│       └── ...
│
├── auth/
│   ├── student-login.php
│   ├── student-register.php
│   ├── admin-login.php
│   └── ...
│
├── config/
│   └── db.php
│
├── database/
│   └── Database files
│
├── includes/
│   ├── session-check.php
│   ├── student-sidebar.php
│   └── ...
│
├── student/
│   ├── dashboard.php
│   ├── courses.php
│   ├── assignments.php
│   ├── quizzes.php
│   ├── live-lectures.php
│   ├── recorded-lectures.php
│   ├── materials.php
│   ├── notifications.php
│   ├── profile.php
│   └── ...
│
├── index.php
│
└── README.md
```

**Note:** This is a representative structure of the main repository directories. Additional PHP pages and supporting files are present in the project.

### Folder Description

| Folder/File | Description |
|---|---|
| `admin/` | Administrator dashboard and management modules. |
| `api/` | Backend API endpoints. |
| `assets/` | CSS, JavaScript, and uploaded resources. |
| `assets/css/` | Stylesheets. |
| `assets/js/` | JavaScript functionality. |
| `assets/uploads/` | Uploaded files and avatars. |
| `auth/` | Student and administrator authentication. |
| `config/` | Database connection and configuration. |
| `database/` | Database-related project files. |
| `includes/` | Shared components and session validation. |
| `student/` | Student dashboard and learning modules. |
| `index.php` | Main landing page. |
| `README.md` | Project documentation. |

---

# 🔄 Application Workflow

## Student Workflow

```text
             Open EduLearn
                   |
                   |
             Student Portal
                   |
             -------------
             |           |
          Register     Login
             |           |
             |     Authentication
             |           |
             -------------
                   |
           Student Dashboard
                   |
       ---------------------------
       |       |       |         |
     Courses Quizzes Assignments Lectures
       |       |       |         |
       ---------------------------
                   |
           Learning Activities
                   |
            Progress Tracking
                   |
             Academic Reports
```

## Admin Workflow

```text
              Open EduLearn
                    |
                Admin Login
                    |
              Authentication
                    |
              Admin Dashboard
                    |
         -------------------------
         |           |           |
      Students     Courses    Academic
      Management  Management  Resources
         |           |           |
         -------------------------
                    |
            Platform Management
```

---

# 🗄️ Database Management

EduLearn uses **MySQL** as its relational database management system.

Database connection and configuration are handled through:

```text
config/db.php
```

### Database Configuration

The current local development configuration is:

| Configuration | Value |
|---|---|
| Database Host | 127.0.0.1 |
| Database Port | 3307 |
| Database Name | edulearn |
| Database Username | root |
| Database Password | Empty by default |
| Character Set | utf8mb4 |
| Time Zone | Asia/Kolkata |

### Database Connectivity

The project uses PHP PDO for database connectivity.

Example:

```php
$pdo = new PDO(
    "mysql:host=127.0.0.1;port=3307;dbname=edulearn;charset=utf8mb4",
    "root",
    "",
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]
);
```

### Database Responsibilities

The database supports the application's academic operations, including:

- Student records.
- Administrator accounts.
- Course information.
- Course enrollments.
- Assignments.
- Assignment submissions.
- Quiz information.
- Quiz questions and results.
- Lecture information.
- Attendance records.
- Notifications.
- Student notification status.
- Academic performance information.

**Important:** Import the database SQL file included in the repository's `database/` directory before running the application.

---

# ⚙️ Installation and Setup

Follow these steps to install and run EduLearn locally.

## Step 1: Install Required Software

Install the following tools:

- XAMPP
- Visual Studio Code
- Web Browser
- Git (optional)

XAMPP provides Apache, PHP, MySQL, and phpMyAdmin.

## Step 2: Clone the Repository

Open your terminal and execute:

```bash
git clone https://github.com/hardikshrimali1510-collab/EduLearnn.git
```

Navigate to the project directory:

```bash
cd EduLearnn
```

Alternatively, download the repository as a ZIP file from GitHub.

## Step 3: Move the Project to htdocs

Copy the project folder into your XAMPP installation directory.

Example:

```text
C:/xampp/htdocs/EduLearnn/
```

## Step 4: Start XAMPP Services

Open XAMPP Control Panel.

Start:

- Apache
- MySQL

Make sure both services are running.

## Step 5: Configure MySQL

Open phpMyAdmin:

```text
http://localhost/phpmyadmin
```

Create a database named:

```sql
CREATE DATABASE edulearn;
```

Select the `edulearn` database and import the SQL file from the project's `database/` directory.

## Step 6: Configure Database Connection

Open:

```text
config/db.php
```

Configure the database credentials according to your MySQL setup.

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'edulearn');
define('BASE_URL', 'http://localhost/edulearn');
```

**Important:** If your project folder is named `EduLearnn`, update `BASE_URL` to match the actual folder name. Also use your actual MySQL port.

## Step 7: Run the Application

Open your browser and visit:

```text
http://localhost/EduLearnn/
```

The EduLearn landing page should now appear.

## Step 8: Access Student Portal

Navigate to:

```text
http://localhost/EduLearnn/auth/student-login.php
```

New students can register through:

```text
http://localhost/EduLearnn/auth/student-register.php
```

## Step 9: Access Admin Portal

Use the administrator login page provided in the `auth/` directory.

Administrator credentials must be configured in the database or through the application's existing admin setup.

---

# 🔧 Configuration

The main configuration file is:

```text
config/db.php
```

It manages:

- Database host.
- Database port.
- Database username.
- Database password.
- Database name.
- Base application URL.
- File upload directory.
- Database connection.
- Time zone.
- Common helper functions.
- CSRF token generation and verification.

### Application Time Zone

The application uses:

```php
date_default_timezone_set('Asia/Kolkata');
```

This ensures that application date and time operations use Indian Standard Time.

### Upload Configuration

The upload directory is configured as:

```php
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
```

Uploaded resources and avatars are stored within the project's upload directory.

---

# 🔐 Security Features

EduLearn includes several security-related mechanisms.

### 1. Session-Based Authentication

The application uses PHP sessions to maintain authenticated user information.

### 2. Separate User Sessions

Separate session identifiers are used for students and administrators.

```php
isLoggedIn();
isAdminLoggedIn();
```

### 3. PDO Prepared Statements

PDO is configured to disable emulated prepared statements.

This supports safer database queries.

### 4. Input Sanitization

The application provides a sanitization helper:

```php
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
```

### 5. CSRF Protection

The application provides CSRF token generation and verification functions.

```php
getCsrfToken();
verifyCsrfToken($token);
```

### 6. Database Error Handling

PDO exceptions are enabled to handle database errors.

### Security Recommendations

For production deployment:

- Use HTTPS.
- Store passwords using secure password hashing.
- Never expose database credentials.
- Disable public error display.
- Validate uploaded file types and sizes.
- Restrict uploaded file execution.
- Use secure session cookie settings.
- Protect administrator routes.
- Use a dedicated database user instead of the root account.
- Keep PHP and dependencies updated.

---

# 🎨 User Interface and Design

EduLearn provides a modern interface focused on accessibility and usability.

### Design Elements

- Modern landing page.
- Responsive navigation bar.
- Feature-based sections.
- Dashboard layouts.
- Glass-style UI components.
- Gradient-based visual elements.
- Bootstrap components.
- Bootstrap Icons.
- Light and dark theme support.
- Responsive layouts.
- Interactive JavaScript elements.

### Main Landing Page Sections

The landing page includes:

1. Navigation Bar
2. Hero Section
3. Platform Features
4. About EduLearn
5. Mission and Vision
6. Why Choose EduLearn
7. How It Works
8. Platform Statistics
9. Footer

The landing page provides direct navigation to student registration and login.

---

# 🔌 API Information

EduLearn includes an API directory:

```text
api/
```

The repository includes:

```text
api/quiz.php
```

This endpoint is associated with quiz-related application functionality.

API operations should be tested according to the endpoint's implementation and expected request parameters.

---

# 🧪 Testing

The application should be tested across its major modules.

### Student Module Testing

- Student registration.
- Student login.
- Dashboard loading.
- Course browsing.
- Course enrollment.
- Lecture access.
- Recorded lecture access.
- Study material access.
- Assignment submission.
- Quiz participation.
- Quiz result calculation.
- Attendance information.
- Notification management.
- Profile updates.

### Admin Module Testing

- Administrator login.
- Admin dashboard.
- Student management.
- Course management.
- Study material uploads.
- Quiz creation.
- Lecture management.
- Academic activity management.

### Database Testing

- Database connection.
- Data insertion.
- Data retrieval.
- Data updates.
- Data deletion.
- Session validation.
- File upload handling.

---

# 🛠️ Troubleshooting

### 1. Database Connection Error

**Possible causes:**

- MySQL is not running.
- Incorrect database name.
- Incorrect username or password.
- Incorrect MySQL port.

**Solution:**

Verify the settings in:

```text
config/db.php
```

### 2. Page Not Found

**Possible causes:**

- Incorrect project folder name.
- Incorrect BASE_URL.
- Apache is not running.

**Solution:**

Verify the project location inside `htdocs` and check the application URL.

### 3. Uploaded Files Not Displaying

**Possible causes:**

- Incorrect upload directory.
- Missing files.
- Incorrect folder permissions.

**Solution:**

Check:

```text
assets/uploads/
```

### 4. Login Problems

**Possible causes:**

- Incorrect credentials.
- Account not registered.
- Database records missing.
- Session issues.

**Solution:**

Verify the account information and database configuration.

---

# 🔮 Future Enhancements

The following improvements can further enhance EduLearn:

- Mobile application integration.
- AI-powered personalized learning recommendations.
- Advanced analytics dashboard.
- Online video conferencing integration.
- Automated email notifications.
- Certificate generation.
- Advanced course recommendation system.
- Multi-language support.
- Advanced reporting and downloadable reports.
- Learning progress analytics.
- Enhanced communication between students and faculty.
- Improved security and production deployment support.

---

# 🤝 Contributing

Contributions and suggestions are welcome.

To contribute:

1. Fork the repository.
2. Create a new branch.

```bash
git checkout -b feature/your-feature-name
```

3. Make your changes.
4. Commit your changes.

```bash
git commit -m "Add new feature"
```

5. Push the branch.

```bash
git push origin feature/your-feature-name
```

6. Create a Pull Request.

---

# 👨‍💻 Author

**Hardik Shrimali**

Project: EduLearn – Student Learning Management System

GitHub Profile:

https://github.com/hardikshrimali1510-collab

Project Repository:

https://github.com/hardikshrimali1510-collab/EduLearnn

---

# 📜 License

This project is developed for educational and learning purposes.

A specific open-source license should be added to the repository if permission for redistribution and reuse is intended.

---

<p align="center">
  <strong>🎓 EduLearn – Learn Without Limits</strong>
  <br>
  Making Digital Learning Smarter, Simpler, and More Accessible.
</p>
