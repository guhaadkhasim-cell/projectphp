# JUST Campus Hub

A campus news, events, and notice site for the Web Application Development coursework (PHP and MySQL), class CA23s, Jamhuriya University of Science and Technology.

Visitors read the public site. Registered users sign in to a control panel. Administrators and editors add, update, and delete the records that the public pages display. Everything a visitor reads is loaded from MySQL.

## Group members

Fill this in before you submit.

| # | Name | Student ID |
|---|------|------------|
| 1 | | |
| 2 | | |
| 3 | | |
| 4 | | |

## What the project covers

| Requirement | Where it lives |
|-------------|----------------|
| Home page with header, horizontal navigation, left sidebar, content, and footer | `index.php`, `includes/header.php`, `includes/nav.php`, `includes/sidebar.php`, `includes/footer.php` |
| External style sheet | `css/style.css` |
| Database connection page | `connection.php` |
| Registration with auto ID, name, sex, username, password, phone, email, profile picture, user type, status, reset, and submit | `register.php` |
| Login with remember me, sign up, and forgot password | `login.php`, `forgot-password.php`, `reset-password.php` |
| Cookies and sessions | `includes/auth.php` |
| Logout that destroys the session and the login cookies | `logout.php` |
| Session ends after 5 idle minutes | `includes/auth.php` (`SESSION_TIMEOUT`) and the dashboard countdown |
| Insert, update, and delete in the dashboard | `dashboard/users.php`, `posts.php`, `events.php`, `notices.php`, `categories.php`, `pages.php`, `messages.php`, `settings.php` |
| Form validation | Server checks in each form, plus `js/main.js` |

## Setup (XAMPP)

1. Copy this folder into `C:\xampp\htdocs\php` (or keep it there if it already is the project folder).
2. Start **Apache** and **MySQL** from the XAMPP control panel.
3. Open phpMyAdmin and import `database/just_campus_hub.sql`.
4. If MySQL uses a password, set `DB_USER` and `DB_PASS` at the top of `connection.php`.
5. Visit `http://localhost/php/`.

The site also works if the folder is the Apache document root. Links are built from the folder path.

## Demo accounts

| Username | Password | What they can do |
|----------|----------|------------------|
| `admin` | `Admin@123` | Users and all content |
| `editor` | `Editor@123` | News, events, notices, pages, messages, and site text |
| `member` | `Member@123` | Dashboard overview and their own profile |

An account with status **Not Active** cannot sign in.

## How sign-in works

- The session cookie is the login. It expires after **5 minutes** without a page request. The dashboard shows the time left. When it runs out, the login page explains that the session expired.
- `just_user` and `just_role` are tracking cookies. Logout deletes them and destroys the session.
- **Remember me** stores only the username in `just_remember`, so the login form can refill it. It does not keep anyone signed in past the 5-minute limit.
- **Forgot password** stores a one-hour token. On a classroom PC without email, the reset link is shown on the forgot-password page.

## Roles

- **Admin** manages users and content. The last active administrator cannot be deleted or deactivated.
- **Editor** manages content, not user accounts.
- **Member** can update their own profile.

The registration form includes user type and status because the brief asks for those controls. An administrator can change them later from **Users**.

## Database

`just_campus_hub` holds users, categories, posts, events, notices, pages, settings, messages, and password resets. The schema and sample rows are in `database/just_campus_hub.sql`.

Uploaded images go in `uploads/profiles` and `uploads/posts`. PHP files cannot run from those folders.
