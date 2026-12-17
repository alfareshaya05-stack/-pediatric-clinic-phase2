# 🏥 PediaCare — Pediatric Clinic Appointment Management System

A full-stack PHP web application for managing pediatric clinic appointments, featuring three separate dashboards (Parent, Doctor, Admin), an intelligent AI chatbot, and a modern responsive UI.

---

## Phase 2

Start with the [validation guide](docs/phase2.md), [traceability matrix](docs/traceability.md), [implementation note](docs/implementation.md) and [AI log](docs/ai-log.md). Docker uses a separate MySQL volume. Skip the XAMPP wizard for Docker and existing databases. Keep the project checkout and private configuration outside public web roots.

## 🚀 Quick Start (XAMPP)

### Step 1 — Copy Project
```
htdocs/
└── pediatric-clinic/   ← place entire folder here
```

### Step 2 — Start XAMPP
- Start **Apache** and **MySQL** in XAMPP Control Panel

### Step 3 — Configure Database
The original local defaults remain available. Supply DB_HOST, DB_USER, DB_PASS and DB_NAME through the server environment if needed. Only run setup on a fresh disposable installation.

### Step 4 — Run Setup Wizard
Open in browser:
```
http://localhost/pediatric-clinic/setup.php
```
Click **"Install Database & Seed Data"** — creates all tables and demo accounts.

### Step 5 — Launch
```
http://localhost/pediatric-clinic/
```

---

## 🔑 Demo Login Credentials

All accounts use password: **`password`**

| Role           | Email                   |
|----------------|-------------------------|
| 👪 Parent      | jane@example.com        |
| 🍼 Pediatrician| sarah@clinic.com        |
| 👂 ENT Doctor  | priya@clinic.com        |
| 🦷 Dentist     | carlos@clinic.com       |
| 🦴 Orthopedist | amanda@clinic.com       |
| 🌸 Dermatologist| yusuf@clinic.com       |
| ⚙️ Admin       | admin@clinic.com        |
| 📋 Receptionist| reception@clinic.com    |

---

## 🤖 AI Chatbot Setup (PediaBot)

PediaBot uses the Anthropic Claude API for intelligent conversations.

Optionally set ANTHROPIC_API_KEY in the server environment. Never paste keys into PHP files. Use synthetic examples only.

Without the API key, PediaBot uses a smart built-in fallback engine covering common pediatric topics.

---

## 📁 Project Structure

```
pediatric-clinic/
├── index.php                    # Landing page
├── setup.php                    # Installation wizard
├── database.sql                 # Full MySQL schema + seed data
├── 404.php                      # Error page
├── .htaccess                    # Apache config
│
├── auth/
│   ├── parent-login.php         # Parent login
│   ├── parent-register.php      # Parent registration
│   ├── forgot-password.php      # Password reset
│   ├── doctor-login.php         # Doctor login
│   ├── admin-login.php          # Admin/receptionist login
│   └── logout.php               # Session destroy
│
├── parent/
│   ├── dashboard.php            # Parent home
│   ├── children.php             # Child profile management
│   ├── book-appointment.php     # 4-step booking wizard
│   ├── appointments.php         # Appointment history
│   ├── notifications.php        # Parent notifications
│   └── profile.php              # Account settings
│
├── doctor/
│   ├── dashboard.php            # Doctor home + today's schedule
│   ├── appointments.php         # Full appointment list
│   ├── schedule.php             # Weekly calendar view
│   ├── patients.php             # Patient directory
│   ├── notifications.php        # Doctor notifications
│   ├── profile.php              # Doctor profile
│   └── save-notes.php           # Medical notes handler
│
├── admin/
│   ├── dashboard.php            # Admin overview + stats
│   ├── appointments.php         # Appointment management
│   ├── doctors.php              # Doctor CRUD
│   ├── parents.php              # Parent directory
│   ├── schedules.php            # Doctor schedule management
│   ├── departments.php          # Department CRUD
│   ├── notifications.php        # Admin notifications
│   └── settings.php             # Admin profile + system info
│
├── api/
│   ├── chatbot.php              # AI chatbot endpoint (Claude)
│   ├── get-doctors.php          # Doctors by department
│   ├── get-slots.php            # Available time slots
│   └── mark-notifications-read.php
│
├── includes/
│   ├── config.php               # DB config + constants
│   ├── helpers.php              # Shared PHP functions
│   └── layout.php               # Dashboard layout renderer
│
└── assets/
    ├── css/style.css            # Main stylesheet
    ├── js/main.js               # Core JS (modals, forms, UX)
    ├── js/chatbot.js            # PediaBot AI chatbot
    └── uploads/                 # User-uploaded files
        ├── children/            # Medical images
        └── profiles/            # Profile photos
```

---

## 🏥 Features

### Parent Portal
- ✅ Register / Login / Forgot Password
- ✅ Add/Edit/Delete child profiles with medical history & image upload
- ✅ 4-step appointment booking wizard
- ✅ Department → Doctor → Date → Time slot selection
- ✅ Urgent appointment flag with reason
- ✅ Double-booking prevention
- ✅ Cancel appointments
- ✅ Real-time notifications
- ✅ Profile management

### Doctor Portal
- ✅ Today's appointment schedule
- ✅ Weekly calendar view
- ✅ Patient directory with medical info
- ✅ Add medical notes / mark complete
- ✅ Urgent appointment alerts
- ✅ Notifications

### Admin / Receptionist Portal
- ✅ System statistics dashboard
- ✅ Confirm / cancel / complete appointments
- ✅ Add / edit / deactivate doctors
- ✅ Manage doctor schedules (working hours)
- ✅ Manage departments
- ✅ View all parents & their activity
- ✅ Full appointment search & filter

### AI Chatbot (PediaBot)
- ✅ Powered by Claude (Anthropic)
- ✅ Full conversation context (last 20 turns)
- ✅ Pediatric health guidance
- ✅ Appointment booking help
- ✅ Emergency detection & 911 routing
- ✅ Smart quick replies
- ✅ Word-by-word streaming animation
- ✅ Intelligent fallback engine
- ✅ Markdown rendering
- ✅ User context awareness
- ✅ Clear chat / conversation history

---

## 🛠 Technology Stack

| Layer      | Technology                          |
|------------|-------------------------------------|
| Backend    | PHP 7.4+ (PDO, sessions, file upload)|
| Database   | MySQL 5.7+                          |
| Frontend   | HTML5, CSS3, Vanilla JavaScript     |
| AI         | Claude claude-sonnet-4-20250514 (Anthropic) |
| Server     | Apache (XAMPP)                      |
| Design     | Custom CSS design system, Google Fonts |

---

## 🔒 Security Features

- Passwords hashed with bcrypt (`password_hash`)
- SQL injection prevention via PDO prepared statements
- XSS prevention via `htmlspecialchars` on all output
- Session-based authentication with role separation
- File upload validation (type + size)
- Double-booking prevention at DB level (UNIQUE constraint)
- Directory listing disabled via .htaccess
- Includes folder access blocked

---

## 📞 Support

For questions or issues, contact the development team or open a support ticket at the clinic.

**PediaCare Clinic** · 123 Health Avenue, Medical District · +1 (555) 123-4567
