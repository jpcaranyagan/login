# Login System - PHP & XAMPP

A comprehensive login system with password strength checking, login attempt tracking, and user management features.

## Features

### 1. Password Template with Strength Checker
- **Password Rules:**
  - Minimum 8 characters
  - At least one uppercase letter
  - At least one lowercase letter
  - At least one number
  - At least one special character
- **Password Strength Indicator:** Weak, Medium, Strong

### 2. Login Attempts System (Account Lockout Policy)
- Maximum of 3 failed login attempts
- After 3 failed tries, account becomes locked for 30 minutes
- Locked accounts cannot login
- Unlocking must be done by Admin

### 3. User Management Module (Admin Account)
Admin can:
- View and register new users with user level (admin/regular) and restrictions (add, edit, view)
- Edit user information
- Activate/Deactivate accounts
- Unlock locked users
- Reset passwords

### 4. New User Registration
- Username and password
- Password strength meter
- User Level selection (admin/regular)
- Restrictions (add, edit, view)

## Installation & Setup

### Prerequisites
- XAMPP installed and running
- PHP 7.4 or higher
- MySQL/MariaDB

### Step 1: Database Setup

1. Start XAMPP and ensure Apache and MySQL are running
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Import the `database.sql` file:
   - Click on "Import" tab
   - Choose file: `database.sql`
   - Click "Go"

   OR manually run the SQL commands in the SQL tab

### Step 2: Configure Database Connection

Edit `config.php` if your database credentials are different:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Change if you have a password
define('DB_NAME', 'login_system');
```

### Step 3: Create Admin User

After importing the database, create the default admin user:

1. Open `setup_admin.php` in your browser: `http://localhost/login/setup_admin.php`
2. This will create the admin user with:
   - **Username:** `admin`
   - **Password:** `Admin@123`
3. **IMPORTANT:** Delete `setup_admin.php` after use for security!

**Alternative:** To create a custom admin password:
1. Open `generate_password_hash.php` in your browser
2. Enter your desired password
3. Copy the generated hash
4. Run this SQL in phpMyAdmin:
   ```sql
   INSERT INTO users (username, password, user_level, restrictions, status) 
   VALUES ('admin', 'YOUR_HASH_HERE', 'admin', '{"add": true, "edit": true, "view": true}', 'active');
   ```

### Step 4: Access the System

1. Open your browser and navigate to: `http://localhost/login/`
2. Login with the default admin credentials
3. Start managing users!

## File Structure

```
login/
├── config.php                 # Database configuration and session management
├── database.sql               # Database schema
├── login.php                  # Login page
├── register.php               # Public user registration
├── dashboard.php              # Regular user dashboard
├── admin_dashboard.php        # Admin user management dashboard
├── admin_register.php         # Admin user registration page
├── admin_edit_user.php        # Edit user information
├── logout.php                 # Logout functionality
├── password-strength.js       # Password strength checker JavaScript
├── style.css                  # Modern UI styling
├── generate_password_hash.php # Password hash generator utility
└── README.md                  # This file
```

## Usage

### For Regular Users
1. Register a new account at `register.php`
2. Login at `login.php`
3. View dashboard at `dashboard.php`

### For Administrators
1. Login with admin credentials
2. Access Admin Dashboard
3. Manage users:
   - View all users
   - Register new users
   - Edit user information
   - Activate/Deactivate accounts
   - Unlock locked accounts
   - Reset user passwords
   - Delete users

## Security Features

- Password hashing using PHP's `password_hash()` function
- Session management with timeout (30 minutes)
- SQL injection protection using prepared statements
- XSS protection using `htmlspecialchars()`
- Account lockout after failed login attempts
- Admin-only access controls

## Password Requirements

All passwords must meet these criteria:
- Minimum 8 characters
- At least one uppercase letter (A-Z)
- At least one lowercase letter (a-z)
- At least one number (0-9)
- At least one special character (!@#$%^&*()_+-=[]{}|;:,.<>?)

## Troubleshooting

### Database Connection Error
- Ensure MySQL is running in XAMPP
- Check database credentials in `config.php`
- Verify database `login_system` exists

### Session Issues
- Check PHP session configuration
- Ensure cookies are enabled in browser
- Clear browser cache and cookies

### Password Not Working
- Ensure password meets all requirements
- Check password strength indicator
- Verify password hash in database

## Notes

- Default admin password should be changed immediately
- Session timeout is set to 30 minutes
- Account lockout duration is 30 minutes
- All passwords are hashed using bcrypt

## License

This project is provided as-is for educational purposes.

