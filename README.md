# EventPro — Event Management System
**Student:** TIOKOU NJOMOU YAKIN LARSON  
**Institution:** African Institute of Computer Sciences Cameroon (Paul Biya Centre of Excellence)  
**Class:** BA2B · Academic Year 2025/2026  
**Supervisor:** MR. TCHOUA  

---

## Quick Setup (XAMPP)

1. Copy the `eventpro/` folder into `C:\xampp\htdocs\`
2. Start **Apache** in XAMPP Control Panel *(no MySQL needed — uses SQLite)*
3. Open browser → `http://localhost/eventpro/`
4. Login with demo credentials:

| Field    | Value                  |
|----------|------------------------|
| Email    | larson@aimscam.edu     |
| Password | larson2026             |

> The SQLite database is auto-created at `eventpro/database/eventpro.db` on first visit.  
> Sample data (8 events, ~100 attendees) is seeded automatically.

---

## Screens Implemented

| # | Screen         | File           | Description |
|---|----------------|----------------|-------------|
| 1 | Login          | index.php      | Email/password auth, CSRF, bcrypt, session |
| 2 | Events         | events.php     | Grid/list view, filter, search, delete |
| 3 | Create Event   | create.php     | Full form, live preview, emoji & color picker, edit mode |
| 4 | Attendees      | attendees.php  | Register, filter, inline status, check-in, remove |
| 5 | Reports        | reports.php    | KPIs, charts, revenue, top events, category breakdown |
| 6 | Profile        | profile.php    | Edit profile, change password, academic info, requirements |

## File Structure
```
eventpro/
├── index.php           Login page
├── logout.php          Session logout
├── dashboard.php       Main dashboard
├── events.php          Events listing
├── create.php          Create / Edit event
├── attendees.php       Attendees management
├── reports.php         Reports & analytics
├── profile.php         Profile & requirements
├── includes/
│   ├── database.php    PDO SQLite + migrations + seed
│   ├── helpers.php     Auth, flash, CSRF, utils
│   ├── header.php      Shared layout + sidebar
│   └── footer.php      Closing tags + JS
└── database/
    └── eventpro.db     Auto-created SQLite file
```

## Tech Stack
- **PHP 8+** — No frameworks, pure procedural + PDO
- **SQLite** — Embedded DB, zero configuration
- **XAMPP Apache** — Local server
- **HTML5 / CSS3** — CSS custom properties, grid, flex
- **Vanilla JavaScript** — Live preview, check-in toggling
- **Google Fonts** — Fraunces (editorial serif) + Figtree + JetBrains Mono
