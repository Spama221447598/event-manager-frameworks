PS C:\xampp\htdocs\laravel_projects\Event Management System> git push -u origin main
To https://github.com/Spama221447598/event-manager-frameworks.git
 ! [rejected]        main -> main (fetch first)
error: failed to push some refs to 'https://github.com/Spama221447598/event-manager-frameworks.git'
hint: Updates were rejected because the remote contains work that you do not
hint: have locally. This is usually caused by another repository pushing to
hint: the same ref. If you want to integrate the remote changes, use
hint: 'git pull' before pushing again.
hint: See the 'Note about fast-forwards' in 'git push --help' for details.
PS C:\xampp\htdocs\laravel_projects\Event Management System>  git pull origin main --allow-unrelated-histories
error: Pulling is not possible because you have unmerged files.
hint: Fix them up in the work tree, and then use 'git add/rm <file>'
hint: as appropriate to mark resolution and make a commit.
fatal: Exiting because of an unresolved conflict.
A README.md file at the root of the repository, detailing:
o Technologies and frameworks used.
o Setup and installation instructions.
o A guide on how to use the developed application platform, including user registration,
posting, and administrative functions.
o Additional documentation inside the code, such as comments and docstrings, to explain
the purpose and logic of complex code sections.
2. Live Demo (Optional but Recommended):
• A link to a live version of the blog platform hosted on a platform
# Event Management System

A robust, web-based platform built to streamline the process of organizing, discovering, and managing events. The application provides roles for administrators, event organizers, and standard users to interact seamlessly.

---

## 🛠️ Technologies and Frameworks Used

This application is built using a modern, scalable web development stack:

*   **Backend Framework:** [Laravel 11](https://laravel.com) (PHP 8.2+)
*   **Database:** MySQL / MariaDB (via XAMPP)
*   **Frontend Templating:** Blade Template Engine
*   **Styling & UI:** Tailwind CSS / Bootstrap 5
*   **Version Control:** Git & GitHub

---

## ⚙️ Setup and Installation Instructions

Follow these steps to set up and run the application locally on your machine using XAMPP:

### Prerequisite Checklist
*   [XAMPP](https://apachefriends.org) installed (with PHP 8.2+ and MySQL enabled).
*   [Composer](https://getcomposer.org) installed globally.
*   [Node.js and npm](https://nodejs.org) installed.

### Step-by-Step Installation

1. **Clone the Repository**
   Open your terminal (e.g., PowerShell in XAMPP `htdocs`), navigate to your project folder, and ensure your branch is tracked:
   ```bash
   cd "C:\xampp\htdocs\laravel_projects\Event Management System"
   ```

2. **Install Composer Dependencies**
   ```bash
   composer install
   ```

3. **Install Frontend Dependencies**
   ```bash
   npm install && npm run build
   ```

4. **Configure Environment Variables**
   Copy the example environment file to create your own configuration:
   ```bash
   cp .env.example .env
   ```

5. **Generate the Application Key**
   ```bash
   php artisan key:generate
   ```

6. **Configure the Database Connection**
   Open the `.env` file in your text editor and update the database fields to match XAMPP defaults:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=event_management_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```

7. **Run Database Migrations and Seeders**
   Create the database tables and populate them with initial mock data (including admin accounts):
   ```bash
   php artisan migrate --seed
   ```

8. **Start the Development Server**
   ```bash
   php artisan serve
   ```
   The application will now be available locally at `http://127.0.0.1:8000`.

---

## 📖 User Application Guide

This platform features a role-based access control system tailored for three distinct user activities:

### 1. User Registration & Authentication
*   **Registration:** New users can sign up by clicking **Register** on the navbar, filling in their name, email, and password.
*   **Login:** Registered users use the **Login** portal to access their specific dashboard.
*   **Session Management:** Users can update their profiles or securely log out at any time.

### 2. Posting and Managing Events
*   **Creating Events:** Logged-in users (or organizers) can navigate to their dashboard and click **Create Event**. They must fill out a form specifying the title, description, date, time, venue, and ticketing info.
*   **Managing Posts:** Creators can view a dedicated list of their own events to **Edit** event details or **Delete/Cancel** an event if schedules change.
*   **Browsing:** Public visitors can search, filter, and view event details without mandatory registration.

### 3. Administrative Functions
*   **Admin Dashboard:** Dedicated system administrators gain access to a restricted backend control panel.
*   **User Management:** Admins can view, edit, suspend, or delete any user or organizer account violating community guidelines.
*   **Content Moderation:** Admins possess global privileges to approve pending event submissions, hide inappropriate listings, and manage event categories.

---

## 💻 Internal Code Documentation & Standards

To ensure code maintainability, complex logic within this project is strictly documented using clean architectural patterns:

### Eloquent Observers
Instead of cluttering controllers, side-effects (like sending automated emails or generating system logs upon event creation) are handled using isolated **Laravel Observers** located in the `app/Observers/` directory.

### Structural Code Standards
*   **PHPDoc Blocks:** Every controller method, model relationship, and service class includes a structural block defining input parameters, returned types, and structural intent.
*   **Inline Explanations:** Non-obvious logic steps—such as multi-table database transactions or time-zone offset conversions—include explicit inline comments.

*Example pattern used within this codebase:*
```php
/**
 * Handle the Event "created" event.
 * Triggered automatically via app/Observers/EventObserver.php
 *
 * @param  \App\Models\Event  \$event
 * @return void
 */
public function created(Event \$event)
{
    // Check if the event requires administrative verification prior to publishing
    if (\$event->requires_moderation) {
        Notification::send(Admin::all(), new NewEventAwaitingApproval(\$event));
    }
}
```
