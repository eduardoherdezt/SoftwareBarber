# Charlies Cuts Barber - Website & Booking System

A modern, mobile-responsive barber services website built with PHP and MySQL. Features include service display, online booking system, before/after gallery, and admin panel.

## 🎨 Features

✨ **Frontend**
- Mobile-first responsive design (Black & Blue theme)
- Interactive service gallery
- Online appointment booking
- Before/After gallery showcase
- Contact information section
- Smooth animations and transitions

👨‍💼 **Admin Panel**
- Service management (Add, Edit, Delete)
- Booking management and status updates
- Weekly business hours management
- Gallery management
- Dashboard with statistics
- Secure admin login

🗄️ **Backend**
- MySQL database with well-structured tables
- RESTful API endpoints
- Form validation and sanitization
- Appointment logging

## 📋 Requirements

- PHP 7.4+ (with MySQLi extension)
- MySQL 5.7+
- A local server (XAMPP, WAMP, LAMP, or similar)
- Modern web browser

## 🚀 Installation

### Step 1: Setup Local Server

1. **Install XAMPP** (recommended):
   - Download from: https://www.apachefriends.org/
   - Extract to `C:\xampp` or preferred location

### Step 2: Move Project Files

1. Place the entire `BarberSoftware` folder in:
   - **XAMPP**: `C:\xampp\htdocs\BarberSoftware`

### Step 3: Start Services

1. Open XAMPP Control Panel
2. Start **Apache** and **MySQL**

### Step 4: Create Database

1. Open **phpMyAdmin** (usually at `http://localhost/phpmyadmin`)
2. Create a new database:
   - Database name: `barber_shop`
   - Collation: `utf8_general_ci`

### Step 5: Initialize Database

1. Open in your browser:
   ```
   http://localhost/BarberSoftware/setup_db.php
   ```
2. You should see: "Database initialized successfully!"

## 🎯 Accessing the Website

### Public Website
```
http://localhost/BarberSoftware/index.html
```

### Admin Panel
```
http://localhost/BarberSoftware/admin/login.php
```

**Default Admin Credentials:**
- Username: `admin`
- Password: `admin123`

⚠️ **Change these credentials immediately in production!**

## 📁 Project Structure

```
BarberSoftware/
├── index.html              # Main website
├── styles.css              # CSS styling (Black & Blue theme)
├── app.js                  # Frontend JavaScript
├── config.php              # Database configuration
├── setup_db.php            # Database initialization
├── bookings.log            # Booking records
├── api/
│   ├── get_services.php    # Fetch services API
│   ├── get_gallery.php     # Fetch gallery API
│   └── book_appointment.php # Create booking API
├── admin/
│   ├── login.php           # Admin login page
│   ├── dashboard.php       # Admin dashboard
│   ├── manage_services.php # Service management
│   ├── manage_bookings.php # Booking management
│   ├── manage_gallery.php  # Gallery management
│   └── logout.php          # Admin logout
└── uploads/                # For future image uploads
```

## 🛠️ Customization

### Change Business Info
Edit `config.php`:
```php
define('BUSINESS_NAME', 'Your Barber Shop');
define('BUSINESS_PHONE', '+1 (555) 123-4567');
define('BUSINESS_EMAIL', 'your@email.com');
define('BUSINESS_ADDRESS', 'Your Address Here');
```

### Change Colors
Edit `styles.css` root variables:
```css
:root {
    --primary-dark: #000000;      /* Black */
    --primary-blue: #1e3a8a;      /* Dark Blue */
    --secondary-blue: #3b82f6;    /* Bright Blue */
    /* ... more colors ... */
}
```

### Add Services
1. Go to Admin Dashboard → Manage Services
2. Click "Add New Service"
3. Fill in name, description, price, and duration
4. Submit

### Set Business Hours
1. If upgrading an existing installation, open `setup_db.php` once to create the business hours table without overwriting existing hours.
2. Go to Admin Dashboard → Business Hours.
3. Set opening and closing times for each day, or uncheck a closed day, then save.

The schedule uses same-day hours in the server's local time zone. Appointments are offered every 30 minutes from opening, and existing appointments are not changed when hours are updated. The public contact hours and booking availability use the saved schedule.

### View Bookings by Day
Go to Admin Dashboard → View Bookings and select a day on the calendar to see its appointments. Use **Show all bookings** to return to the full list. The calendar loads FullCalendar from jsDelivr; if it is unavailable, the full booking list remains accessible.

### Add Gallery Items
1. Go to Admin Dashboard → Manage Gallery
2. Click "Add Gallery Item"
3. Enter title and before/after images (emoji or URLs)
4. Submit

## 📱 Mobile Responsive

The website is fully optimized for:
- 📱 Mobile phones (320px - 480px)
- 📱 Tablets (481px - 768px)
- 💻 Desktops (769px+)

## 🔒 Security Notes

- Always change default admin password
- Use HTTPS in production
- Sanitize all user inputs (already implemented)
- Keep PHP and MySQL updated
- Backup your database regularly

## 📊 Database Schema

### services table
```
id, name, description, price, duration, image_url, created_at
```

### bookings table
```
id, client_name, client_phone, client_email, service_id, booking_date, booking_time, status, created_at
```

### gallery table
```
id, title, before_image, after_image, service_id, created_at
```

### admin_users table
```
id, username, password, created_at
```

## 🐛 Troubleshooting

### "Connection failed" error
- Ensure MySQL is running in XAMPP
- Check database credentials in `config.php`
- Database name should be `barber_shop`

### Admin login not working
- Clear browser cache and cookies
- Verify credentials are `admin` / `admin123`
- Check if `admin_users` table exists in database

### Bookings not saving
- Check `api/book_appointment.php` permissions
- Verify `bookings.log` file is writable
- Check browser console for JavaScript errors

### Gallery not displaying
- Ensure `gallery` table is created (run `setup_db.php`)
- Try adding a gallery item from admin panel

## 💡 Features Guide

### Making Bookings
1. Click "Book Now" button on homepage
2. Fill in your details
3. Select service, date, and time
4. Submit
5. Admin will receive the booking

### Managing Bookings
1. Log in to admin panel
2. Go to "Manage Bookings"
3. Update status (Pending → Confirmed → Completed)
4. Delete if needed

### Services Management
1. Add new services with pricing
2. Edit existing service details
3. Delete services (bookings remain in history)

## 📞 Support

For issues or feature requests, check the browser console (F12) for errors.

## 📄 License

This barber shop website is provided as-is for personal and business use.

---

**Last Updated:** November 2024
**Version:** 1.0
**Built with:** PHP, MySQL, HTML5, CSS3, JavaScript
