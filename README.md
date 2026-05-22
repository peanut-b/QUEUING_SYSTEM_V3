# Queue Management System

A real-time queue management system for local government offices and service centers. This system handles ticket queuing, teller management, and public display monitoring.

## Copyright

**Developer: Spencer G. Restoso - IT**

---

## System Requirements

### Hardware Requirements
- **Server**: Minimum 2GB RAM, 10GB storage
- **Client Computers**: Any device with a modern web browser
- **Display Screens**: Any device with HDMI/composite input for public monitors

### Software Requirements

#### Server
- **Operating System**: Windows (with XAMPP) or Linux
- **Web Server**: Apache 2.4+ or Nginx
- **PHP**: 8.0 or higher
- **Database**: MySQL 5.7+ or MariaDB 10.3+
- **WebSocket Server**: PHP with Ratchet Library (for real-time updates)

#### Clients
- **Browsers**: Chrome 90+, Firefox 88+, Edge 90+, Safari 14+
- **Network**: Local network connection to server

---

## Default Accounts

| Username | Password | Role | Description |
|----------|----------|------|-------------|
| `teller1` | `teller1` | Teller | Counter 1 operator |
| `teller2` | `teller2` | Teller | Counter 2 operator |
| `admin` | `admin123` | Admin | System administrator |

---

## Installation

### 1. Extract Files
Extract the project files to your web server root directory:
```
C:\xampp\htdocs\QUEUSYSTEM\    (for XAMPP on Windows)
/var/www/html/QUEUSYSTEM/      (for Linux)
```

### 2. Setup Database
1. Open phpMyAdmin or MySQL CLI
2. Create a new database named `queue_db`
3. Import the database schema:
```bash
mysql -u root -p queue_db < queue_db.sql
```

### 3. Configure Database Connection
Edit `config/db.php` if needed:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'queue_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 4. Start WebSocket Server
The WebSocket server handles real-time updates between teller stations and public monitors.

**Windows (XAMPP):**
```bash
cd C:\xampp\htdocs\QUEUSYSTEM
php websocket-server.php
```

**Linux:**
```bash
cd /var/www/html/QUEUSYSTEM
php websocket-server.php
```

For production, use PM2 or a system service to keep the WebSocket server running.

---

## How to Use

### 1. Admin Dashboard

Access: `http://your-server/QUEUSYSTEM/admin/`

**Login:** Use `admin` / `admin123`

The admin dashboard allows you to:
- **Manage Tellers**: Add, edit, or remove teller accounts and their assigned counters
- **Manage Counters**: Configure counter names and labels (max 10 counters)
- **Manage Categories**: Set up service categories (e.g., Medical, Burial, Solicitation)
- **View Reports**: See statistics, hourly traffic, and serve times
- **System Settings**: Configure system name, logo, ticket headers/footers, printer settings

### 2. Teller Station

Access: `http://your-server/QUEUSYSTEM/teller/`

**Login:** Use `teller1` / `teller1` (or teller2/teller2)

The teller interface provides:
- **Now Serving Panel**: Displays the current ticket being served
- **Call Next**: Call the next waiting ticket
- **Recall**: Recall the last served ticket
- **Hold**: Put current ticket on hold
- **Served**: Mark ticket as completed
- **Skip**: Skip current ticket to end of queue
- **Recall Held**: Call back a held ticket

### 3. Public Monitor Display

Access: `http://your-server/QUEUSYSTEM/monitor/`

This screen is meant for public display on TV monitors. It shows:
- Active teller stations with current tickets
- Now serving display with ticket number
- Proceed to Counter instruction

### 4. Ticket Kiosk (Optional)

Access: `http://your-server/QUEUSYSTEM/kiosk/`

Customers can:
- Select a service category
- Get a numbered ticket
- See their position in the queue

---

## Workflow

### Serving a Customer

1. **Teller logs in** to their station with username/password
2. **Teller selects categories** they serve and their counter
3. **Customer gets ticket** from kiosk with category and number
4. **Teller clicks "Call Next"** - the ticket appears and monitor updates
5. **Customer goes to counter** shown on the monitor
6. **Teller clicks "Served"** - ticket marked complete, counter clears

### Managing Queue

1. **Hold**: If a customer can't be served immediately, teller clicks "Hold" - ticket goes to held list
2. **Recall Held**: To serve a held ticket, teller clicks "Recall Held"
3. **Skip**: If a customer doesn't respond, teller can "Skip" - ticket goes to end of queue
4. **Recall**: To recall the last served ticket, teller clicks "Recall"

---

## Project Structure

```
QUEUSYSTEM/
├── admin/                  # Admin dashboard
│   └── index.php
├── api/                    # Backend API endpoints
│   ├── admin.php          # Admin operations
│   ├── monitor.php        # Monitor data
│   ├── teller.php         # Teller operations
│   └── queue.php          # Queue operations
├── assets/
│   ├── css/               # Stylesheets
│   ├── js/                # JavaScript files
│   └── img/               # Images and logos
├── config/
│   └── db.php             # Database configuration
├── kiosk/                  # Ticket issuing kiosk
│   └── index.php
├── monitor/                # Public display monitor
│   └── index.php
├── teller/                 # Teller station interface
│   └── index.php
├── websocket-server.php    # Real-time WebSocket server
├── queue_db.sql           # Database schema
└── README.md              # This file
```

---

## API Endpoints

### Admin API (`/QUEUSYSTEM/api/admin.php`)
- `get_stats` - Dashboard statistics
- `get_counters` - List all counters
- `add_counter` / `edit_counter` / `delete_counter`
- `get_users` / `add_user` / `edit_user` / `delete_user`
- `get_settings` / `save_settings`
- `create_admin` - Create new admin account

### Teller API (`/QUEUSYSTEM/api/teller.php`)
- `call` - Call next ticket
- `recall` - Recall last ticket
- `hold` - Hold current ticket
- `serve` - Mark ticket as served
- `skip` - Skip ticket
- `recall_held` - Recall held ticket
- `get_held` - List held tickets

### Monitor API (`/QUEUSYSTEM/api/monitor.php`)
- Returns: `now_serving`, `waiting`, `held`, `active_tellers`

---

## Troubleshooting

### Monitor not updating
1. Ensure WebSocket server is running on port 8080
2. Check browser console for WebSocket connection errors
3. Refresh the monitor page

### Cannot login
1. Verify database connection in `config/db.php`
2. Check that users exist in `users` table
3. Clear browser cookies and try again

### Buttons not working in Teller Dashboard
1. Check PHP error logs
2. Verify session is valid (user exists in database)
3. Ensure WebSocket connection is established

### Foreign Key Constraint Error
This usually means session contains invalid user_id. Clear cookies and re-login.

---

## License

Copyright © 2026 Spencer G. Restoso - IT. All rights reserved.

This project is proprietary software. Unauthorized copying, distribution, or use is prohibited.