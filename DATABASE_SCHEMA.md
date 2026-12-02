# Database Schema - Charlies Cuts Barber

## Database: `barber_shop`

---

## Table 1: `services`
Stores all barber services offered

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT | Auto-increment primary key |
| `name` | VARCHAR(100) | Service name (Haircut, Fade, etc.) |
| `description` | TEXT | Detailed service description |
| `price` | DECIMAL(10,2) | Service price in dollars |
| `duration` | INT | Duration in minutes |
| `image_url` | VARCHAR(255) | Optional service image URL |
| `created_at` | TIMESTAMP | Auto timestamp on creation |

**Example Data:**
```
1 | Haircut | Professional haircut with style consultation | 25.00 | 30 | NULL | 2024-11-17 14:00:00
2 | Fade Cut | Clean fade with line up and edge work | 30.00 | 35 | NULL | 2024-11-17 14:00:00
3 | Beard Trim | Detailed beard trim and shaping | 20.00 | 20 | NULL | 2024-11-17 14:00:00
4 | Full Grooming | Haircut + Beard trim + Styling | 50.00 | 60 | NULL | 2024-11-17 14:00:00
```

---

## Table 2: `bookings`
Stores customer appointment bookings

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT | Auto-increment primary key |
| `client_name` | VARCHAR(100) | Customer's name |
| `client_phone` | VARCHAR(20) | Customer's phone number |
| `client_email` | VARCHAR(100) | Customer's email address |
| `service_id` | INT | Foreign key to services table |
| `booking_date` | DATE | Appointment date (YYYY-MM-DD) |
| `booking_time` | TIME | Appointment time (HH:MM:SS) |
| `status` | VARCHAR(50) | pending/confirmed/completed |
| `created_at` | TIMESTAMP | When booking was created |

**Status Values:**
- `pending` - New booking, awaiting confirmation
- `confirmed` - Appointment confirmed by admin
- `completed` - Appointment completed

**Example Data:**
```
1 | John Doe | 555-123-4567 | john@email.com | 1 | 2024-11-20 | 14:00:00 | pending | 2024-11-17 14:30:00
2 | Jane Smith | 555-987-6543 | jane@email.com | 2 | 2024-11-21 | 10:00:00 | confirmed | 2024-11-17 15:00:00
```

---

## Table 3: `gallery`
Stores before/after gallery items

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT | Auto-increment primary key |
| `title` | VARCHAR(100) | Gallery item title |
| `before_image` | VARCHAR(255) | Before image URL or emoji |
| `after_image` | VARCHAR(255) | After image URL or emoji |
| `service_id` | INT | Foreign key to services table (optional) |
| `created_at` | TIMESTAMP | When item was added |

**Example Data:**
```
1 | Fade Transformation | 📸 | ✨ | 2 | 2024-11-17 14:00:00
2 | Beard Grooming | 📸 | ✨ | 3 | 2024-11-17 14:00:00
3 | Classic Haircut | 📸 | ✨ | 1 | 2024-11-17 14:00:00
```

---

## Table 4: `admin_users`
Stores admin credentials

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT | Auto-increment primary key |
| `username` | VARCHAR(50) | Admin username (UNIQUE) |
| `password` | VARCHAR(255) | Hashed password (bcrypt) |
| `created_at` | TIMESTAMP | When admin account created |

**Example Data:**
```
1 | admin | $2y$10$... (bcrypt hash of 'admin123') | 2024-11-17 14:00:00
```

⚠️ **Never store plain text passwords!**

---

## Business hours: `business_hours`

Stores one weekly schedule row per weekday (1 = Monday through 7 = Sunday).
`open_time` and `close_time` are both NULL when closed; otherwise they contain
the same-day opening and closing times. Database setup creates the table and
adds the original default hours without overwriting saved settings.

---

## SQL Creation Statements

These are automatically created by `setup_db.php`:

```sql
-- Services Table
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2),
    duration INT,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bookings Table
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_name VARCHAR(100) NOT NULL,
    client_phone VARCHAR(20),
    client_email VARCHAR(100),
    service_id INT,
    booking_date DATE,
    booking_time TIME,
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id)
);

-- Gallery Table
CREATE TABLE IF NOT EXISTS gallery (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100),
    before_image VARCHAR(255),
    after_image VARCHAR(255),
    service_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES gallery(id)
);

-- Admin Users Table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

---

## Relationships (Foreign Keys)

```
services (id) ← bookings (service_id)
services (id) ← gallery (service_id)
```

This means:
- Each booking references one service
- Each gallery item can reference one service (or NULL)

---

## Common Queries

### Get all services with average booking time
```sql
SELECT s.*, COUNT(b.id) as total_bookings
FROM services s
LEFT JOIN bookings b ON s.id = b.service_id
GROUP BY s.id;
```

### Get pending bookings
```sql
SELECT b.*, s.name as service_name
FROM bookings b
JOIN services s ON b.service_id = s.id
WHERE b.status = 'pending'
ORDER BY b.booking_date, b.booking_time;
```

### Get gallery items by service
```sql
SELECT g.*, s.name as service_name
FROM gallery g
LEFT JOIN services s ON g.service_id = s.id
WHERE g.service_id = 1;
```

### Get today's bookings
```sql
SELECT b.*, s.name as service_name
FROM bookings b
JOIN services s ON b.service_id = s.id
WHERE DATE(b.booking_date) = CURDATE()
ORDER BY b.booking_time;
```

### Get completed bookings count
```sql
SELECT COUNT(*) as completed_count
FROM bookings
WHERE status = 'completed';
```

---

## Data Types Explained

| Type | Use Case | Example |
|------|----------|---------|
| INT | Whole numbers, IDs | 1, 25, 100 |
| VARCHAR(50) | Short text | 'John Doe', 'admin' |
| TEXT | Long text | Full descriptions |
| DECIMAL(10,2) | Money amounts | 25.00, 50.99 |
| DATE | Date only | 2024-11-20 |
| TIME | Time only | 14:30:00 |
| TIMESTAMP | Date + Time | 2024-11-17 14:00:00 |

---

## Backup Instructions

### Export Database
```bash
mysqldump -u root -p barber_shop > backup.sql
```

### Import Database
```bash
mysql -u root -p barber_shop < backup.sql
```

---

## Maintenance

### View Database Size
```sql
SELECT 
    SUM(ROUND(((data_length + index_length) / 1024 / 1024), 2)) AS 'Size (MB)'
FROM INFORMATION_SCHEMA.TABLES
WHERE table_schema = 'barber_shop';
```

### Optimize Tables
```sql
OPTIMIZE TABLE services, bookings, gallery, admin_users;
```

### Check Table Integrity
```sql
CHECK TABLE services, bookings, gallery, admin_users;
```

---

## Notes

- All times are in UTC (can be adjusted in config.php)
- Timestamps auto-update on creation
- Foreign keys ensure data consistency
- Bookings log is also saved to `bookings.log` file
- Database automatically backs up with exports

---

**Last Updated:** November 2024
