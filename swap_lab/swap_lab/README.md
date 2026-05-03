# ⟨ SwapLab ⟩ — Anonymous Skill Exchange Platform

A full-stack mini project built with **PHP + MySQL + HTML/CSS/JS**.

---

## 📁 Folder Structure

```
swap_lab/
├── index.php              ← Entry point (redirects)
├── login.php              ← Login & Signup
├── dashboard.php          ← Main dashboard
├── skills.php             ← View & manage skills
├── add_skill.php          ← Add skill to profile
├── send_request.php       ← Send swap request
├── view_requests.php      ← View & manage requests
├── sessions.php           ← Session tracking
├── feedback.php           ← Feedback & ratings
├── logout.php             ← Session destroy
├── schema.sql             ← Database schema + sample data
├── css/
│   └── style.css          ← All styles (dark lab theme)
└── includes/
    ├── db.php             ← Database connection
    ├── auth.php           ← Session helpers
    └── nav.php            ← Sidebar navigation partial
```

---

## 🚀 Setup with XAMPP

### 1. Install XAMPP
Download from https://www.apachefriends.org and install.

### 2. Copy project files
Place the `swap_lab/` folder into:
```
C:\xampp\htdocs\swap_lab\       (Windows)
/Applications/XAMPP/htdocs/swap_lab/  (macOS)
```

### 3. Start services
Open XAMPP Control Panel → Start **Apache** and **MySQL**.

### 4. Create the database
- Open your browser and go to: http://localhost/phpmyadmin
- Click **New** → type `swap_lab` → click **Create**
- Click the `swap_lab` database → click **Import** tab
- Click **Choose File** → select `schema.sql` → click **Go**

### 5. Configure DB credentials (if needed)
Edit `includes/db.php` and update if your MySQL has a password:
```php
define('DB_USER', 'root');
define('DB_PASS', '');   // ← add your password here if set
```

### 6. Open the app
Go to: http://localhost/swap_lab/

---

## 🔑 Demo Credentials
All demo users have the password: **password**

| Anon Name     | Email                  | Department        |
|---------------|------------------------|-------------------|
| Anon_Cipher   | alice@example.com      | Computer Science  |
| Anon_Vertex   | bob@example.com        | Design            |
| Anon_Quasar   | carol@example.com      | Mathematics       |
| Anon_Nebula   | dan@example.com        | Marketing         |

> Note: The sample data uses bcrypt hash of "password" (PHP default).
> If login fails, run this in phpMyAdmin SQL tab:
> ```sql
> UPDATE USER SET Password_Hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
> ```

---

## ✅ Features Checklist

| Feature | Status |
|---------|--------|
| User Registration & Login | ✅ |
| Anonymous username system | ✅ |
| Add skills (teach/learn) | ✅ |
| Skill library + create new | ✅ |
| Send swap requests | ✅ |
| View & filter requests | ✅ |
| Accept/Reject/Progress status | ✅ |
| Auto-generate sessions on accept | ✅ |
| Session date/duration tracking | ✅ |
| Feedback & star ratings | ✅ |
| Reputation points system | ✅ |
| Search & filter skills | ✅ |
| Foreign key relationships | ✅ |
| CRUD operations | ✅ |
| Responsive dark UI | ✅ |

---

## 🗄️ Database Schema

```
USER           — profiles with anonymous names
SKILL          — global skill library
USER_SKILL     — links users to skills (teach/learn)
SWAP_REQUEST   — exchange proposals between users
SWAP_SESSION   — individual sessions within a swap
```

All tables have proper foreign key constraints with CASCADE delete.
