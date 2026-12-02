# 🚀 Quick Start Guide - Charlies Cuts Barber Website

## ⚡ 5-Minute Setup

### 1. Install XAMPP
- Download: https://www.apachefriends.org/download.html
- Install to default location
- Run XAMPP Control Panel

### 2. Copy Files
- Move `BarberSoftware` folder to `C:\xampp\htdocs\`

### 3. Start Services
- Open XAMPP Control Panel
- Click "Start" next to Apache
- Click "Start" next to MySQL
- Wait for both to show green

### 4. Create Database
1. Open: `http://localhost/phpmyadmin`
2. Click "New" on left sidebar
3. Database name: `barber_shop`
4. Click "Create"

### 5. Run Setup Script
1. Open: `http://localhost/BarberSoftware/setup_db.php`
2. See success message ✅

### 6. Access Website
- **Website**: `http://localhost/BarberSoftware/index.html`
- **Admin**: `http://localhost/BarberSoftware/admin/login.php`
  - Username: `admin`
  - Password: `admin123`

---

## 🎨 What You Get

### 👁️ Public Website
- ✨ Beautiful black & blue design
- 📱 Works on phones, tablets, desktops
- 📋 Display of services with pricing
- 📸 Before/After gallery
- 📅 Online appointment booking
- 📞 Contact information

### 👨‍💼 Admin Panel
- 🔧 Manage services (add/edit/delete)
- 📅 View and confirm bookings
- 🖼️ Manage gallery images
- 📊 Dashboard with statistics

---

## 🎯 First Steps

### Add Your Services
1. Login to admin panel
2. Go to "Manage Services"
3. Add your barber services:
   - Haircut - $25
   - Fade - $30
   - Beard Trim - $20
   - etc.

### Add Gallery Images
1. Go to "Manage Gallery"
2. Add before/after photos
3. Users will see them on website

### Customize Info
1. Edit `config.php`
2. Change business name, phone, email, address
3. Website will auto-update

---

## 🔧 Configuration

### Database Connection
File: `config.php`
```php
define('DB_HOST', 'localhost');  // Don't change
define('DB_USER', 'root');       // Default
define('DB_PASS', '');           // Empty password (default)
define('DB_NAME', 'barber_shop'); // Database name
```

### Colors
File: `styles.css` (search for `:root`)
- Primary Dark: `#000000` (Black)
- Primary Blue: `#1e3a8a` (Dark Blue)
- Secondary Blue: `#3b82f6` (Bright Blue)

Change these hex codes to customize colors

### Business Information
File: `config.php`
```php
define('BUSINESS_NAME', 'Charlies Cuts Barber');
define('BUSINESS_PHONE', '+1 (555) 123-4567');
define('BUSINESS_EMAIL', 'info@charliescutsbarber.com');
define('BUSINESS_ADDRESS', '123 Main Street, Your City, State 12345');
```

---

## 📱 Mobile Features

The website automatically adapts to:
- **Phones** (320px+): Single column, large touch buttons
- **Tablets** (768px+): Two column layout
- **Desktop** (1024px+): Full multi-column layout

Navigation menu becomes a hamburger menu on mobile! 📱

---

## 🧪 Test It Out

### Test Booking
1. Go to website: `http://localhost/BarberSoftware/index.html`
2. Click "Book Now"
3. Fill in details
4. Submit
5. Check admin panel → "Manage Bookings"

### View Bookings Log
File: `C:\xampp\htdocs\BarberSoftware\bookings.log`
(Text file with all bookings)

---

## ⚠️ Common Issues

### "Cannot connect to database"
```
✓ Check MySQL is running (green in XAMPP)
✓ Check database name is 'barber_shop' in phpMyAdmin
✓ Check config.php has correct values
```

### "Admin login fails"
```
✓ Clear browser cache (Ctrl+Shift+Delete)
✓ Use username: admin, password: admin123
✓ Check admin_users table in phpMyAdmin
```

### "Bookings not saving"
```
✓ Check bookings table exists (run setup_db.php again)
✓ Check browser console for errors (F12)
✓ Verify PHP errors in Apache (XAMPP logs)
```

---

## 🔐 Change Admin Password

1. Open phpMyAdmin
2. Go to database: `barber_shop`
3. Click table: `admin_users`
4. Click "Edit" on admin row
5. Use online tool to hash new password: https://www.php.net/manual/en/function.password-hash.php
6. Replace password field value
7. Click "Go"

For example:
- New password: `mysecure123`
- Hash it online (use PHP hash generator)
- Paste new hash in phpMyAdmin

---

## 📞 Business Contact Info

Update these files with your actual info:

**config.php:**
```php
define('BUSINESS_NAME', 'Your Barber Shop Name');
define('BUSINESS_PHONE', '+1 (555) YOUR-PHONE');
define('BUSINESS_EMAIL', 'your@email.com');
define('BUSINESS_ADDRESS', 'Your Address Here');
```

**index.html:**
Search for the Contact section and update:
- Hours of operation
- Address

---

## 🌐 Deploy to Internet (Optional)

To make website live:

1. Get a web hosting provider (GoDaddy, Bluehost, etc.)
2. Upload files via FTP to `public_html` folder
3. Create MySQL database on hosting
4. Update `config.php` with hosting database credentials
5. Run `setup_db.php` on hosting server
6. Done! Website is live

---

## 📚 File Guide

| File | Purpose |
|------|---------|
| `index.html` | Main website page |
| `styles.css` | All website styling |
| `app.js` | Interactive features |
| `config.php` | Database settings |
| `setup_db.php` | Initialize database |
| `api/` | Backend API endpoints |
| `admin/` | Admin panel pages |

---

## 🎓 Learning Resources

- PHP: https://www.php.net/manual/
- MySQL: https://dev.mysql.com/doc/
- JavaScript: https://developer.mozilla.org/en-US/docs/Web/JavaScript
- CSS: https://developer.mozilla.org/en-US/docs/Web/CSS

---

## ✅ Checklist

Before launching:
- [ ] Database created and initialized
- [ ] Admin password changed
- [ ] Business info updated
- [ ] Services added
- [ ] Gallery items added
- [ ] Website tested on mobile
- [ ] Admin panel tested
- [ ] Booking system tested

---

**You're all set!** 🎉 Enjoy your new barber website!
