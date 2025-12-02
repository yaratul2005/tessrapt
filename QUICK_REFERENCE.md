# Chatopia - Quick Reference Guide

## 🚀 Quick Start (< 5 minutes)

### 1. Setup Database
```bash
# Create database
mysql -u root -p
> CREATE DATABASE chatopia CHARACTER SET utf8mb4;
> EXIT;

# Import schema
mysql -u root -p chatopia < schema.sql
```

### 2. Configure Application
```bash
# Copy database config
cp config/database.example.php config/database.php

# Edit with your credentials
# Edit config/database.php:
#   - DB_HOST = localhost
#   - DB_NAME = chatopia
#   - DB_USER = root
#   - DB_PASS = your_password
```

### 3. Install Dependencies
```bash
composer install
```

### 4. Start Services
```bash
# Terminal 1 - WebSocket Server
php bin/websocket-server.php

# Terminal 2 - Web Server (development)
cd public
php -S localhost:8000
```

### 5. Access Application
```
http://localhost:8000
```

## 📱 User Flows

### Anonymous User
1. Open app → Anonymous Login tab
2. Enter username (3-50 chars) and age (13-120)
3. Click "Enter Chatopia"
4. Select room → Send messages

### Registered User
1. Open app → Register tab
2. Enter email, username, password, age
3. Click "Create Account"
4. Now logged in as registered user

### Login Existing User
1. Open app → Login tab
2. Enter email and password
3. Click "Login"
4. Access account

## 🎮 Features

### Chat Features
- Create public/private rooms
- Send messages in real-time
- See typing indicators
- View online users
- Report inappropriate users

### Profile Features
- Update username/bio (registered users)
- Upload profile picture
- Search other users
- View user profiles

### Admin Features (requires admin account)
- Dashboard with statistics
- Manage users (ban/unban)
- Handle user reports
- Filter inappropriate words
- Manage themes and settings

## 🔧 Configuration Files

### `/config/database.php`
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'chatopia');
define('DB_USER', 'root');
define('DB_PASS', 'password');
```

### `/config/app.php`
```php
define('WEBSOCKET_HOST', '0.0.0.0');
define('WEBSOCKET_PORT', 2346);
define('WEBSOCKET_WORKERS', 4);
define('MAX_MESSAGE_LENGTH', 5000);
```

## 📂 Important Directories

| Directory | Purpose |
|-----------|---------|
| `src/Controllers/` | Request handling |
| `src/Models/` | Data access |
| `public/js/` | Frontend JavaScript |
| `public/css/` | Stylesheets |
| `storage/uploads/` | User files |
| `storage/logs/` | Application logs |

## 🐛 Troubleshooting

### WebSocket Error
```
Error: Connection refused on port 2346
→ Start WebSocket server: php bin/websocket-server.php
```

### Database Error
```
Error: SQLSTATE[HY000]
→ Check config/database.php credentials
→ Verify MySQL is running
```

### Page Blank
```
→ Check browser console for JavaScript errors
→ Verify all JS files are loading (Network tab)
→ Check PHP error logs
```

### Messages Not Showing
```
→ Verify WebSocket server is running
→ Check browser console for errors
→ Verify database has messages table
```

## 📊 Database Tables

| Table | Purpose |
|-------|---------|
| users | User accounts |
| messages | Chat messages |
| chat_rooms | Chat rooms |
| user_reports | User reports |
| blocked_users | Blocked relationships |
| filtered_words | Content filter |
| site_settings | Configuration |
| themes | Theme definitions |
| audit_logs | Admin logs |
| user_keys | Encryption keys |

## 🔐 Security Notes

- Passwords are bcrypt hashed (never stored plain)
- Sessions use secure cookies (HttpOnly, SameSite)
- All database queries use prepared statements
- User input is sanitized and validated
- Messages can be encrypted (E2EE)

## 📞 API Quick Reference

### Authentication
```bash
# Anonymous login
POST /api/auth/anonymous-login
{ "username": "john", "age": 25 }

# Register
POST /api/auth/register
{ "email": "user@example.com", "username": "john", "password": "Pass123!", "age": 25 }

# Login
POST /api/auth/login
{ "email": "user@example.com", "password": "Pass123!" }

# Get current user
GET /api/auth/user

# Logout
POST /api/auth/logout
```

### Chat
```bash
# Get rooms
GET /api/chat/rooms?limit=20&offset=0

# Create room
POST /api/chat/create
{ "name": "General", "is_private": 0 }

# Get messages
GET /api/chat/messages?room_id=1&limit=50&offset=0

# Send message
POST /api/chat/send
{ "room_id": 1, "message": "Hello!" }

# Report user
POST /api/chat/report
{ "reported_user_id": 2, "category": "spam", "description": "Reason" }
```

### Profile
```bash
# Get profile
GET /api/profile?user_id=1

# Update profile
PUT /api/profile
{ "username": "newname", "bio": "My bio" }

# Upload picture
POST /api/profile/picture
FormData with 'picture' file

# Search users
GET /api/profile/search?q=john&limit=20
```

### Admin
```bash
# Dashboard stats
GET /api/admin/dashboard

# Get users
GET /api/admin/users?limit=50&offset=0

# Ban user
POST /api/admin/ban?user_id=2
{ "reason": "Violating terms", "duration": 0 }

# Unban user
POST /api/admin/unban?user_id=2

# Get reports
GET /api/admin/reports?limit=50&offset=0

# Update report
PUT /api/admin/reports?report_id=1
{ "status": "resolved", "notes": "Banned user" }
```

## 🎨 Theme Colors

### Light Mode (Default)
- Primary: #007bff (Blue)
- Secondary: #6c757d (Gray)
- Accent: #28a745 (Green)
- Danger: #dc3545 (Red)
- Background: #ffffff (White)
- Text: #212529 (Dark)

### Dark Mode
- Background: #1a1a1a (Very Dark)
- Text: #e0e0e0 (Light Gray)
- Border: #333333 (Dark Gray)

## 📱 Responsive Breakpoints

| Size | Device | Layout |
|------|--------|--------|
| < 480px | Small Phone | Single column |
| 480-767px | Large Phone | Single column, compact |
| 768-1023px | Tablet | 2 column sidebar |
| 1024-1439px | Desktop | 3 column layout |
| 1440px+ | Large Desktop | Expanded layout |

## 🎯 Performance Tips

1. **Enable Gzip** - Configured in .htaccess
2. **Use CDN** - Serve static assets from CDN
3. **Enable OPcache** - PHP bytecode caching
4. **Use HTTPS** - Required for Web Crypto API in production
5. **Monitor Database** - Query performance is critical

## 📋 Maintenance Tasks

### Daily
- Monitor error logs: `storage/logs/`
- Check database size
- Verify WebSocket connectivity

### Weekly
- Review user reports
- Check banned user expiration
- Backup database

### Monthly
- Clear old logs
- Update dependencies
- Review security logs

## 💡 Tips & Tricks

### Create Test User
```sql
-- Create test admin user (password: Test123!)
INSERT INTO users (username, email, password, age, is_admin) 
VALUES ('admin', 'admin@test.com', '$2y$12$...bcrypt_hash...', 30, 1);
```

### Clear User Sessions
```php
session_destroy();
// Or clear specific session
unset($_SESSION['user_id']);
```

### Export Messages
```sql
SELECT * FROM messages WHERE room_id = 1 
ORDER BY created_at DESC
INTO OUTFILE '/tmp/messages.csv'
FIELDS TERMINATED BY ',' LINES TERMINATED BY '\n';
```

### Monitor WebSocket
```bash
# Check if WebSocket is running
netstat -tlnp | grep 2346

# View WebSocket logs
tail -f storage/logs/websocket.log
```

## 🚨 Emergency Procedures

### WebSocket Down
1. Check: `ps aux | grep websocket-server.php`
2. Kill: `pkill -f websocket-server.php`
3. Restart: `php bin/websocket-server.php`

### Database Down
1. Check: `mysql -u root -p -e "SHOW DATABASES;"`
2. Restart MySQL service
3. Verify connection in config/database.php

### High Database Load
1. Check: `SHOW PROCESSLIST;`
2. Kill slow queries: `KILL QUERY process_id;`
3. Optimize: `ANALYZE TABLE table_name;`

### Memory Issues
1. Check: `free -h`
2. Clear cache: `rm -rf storage/cache/*`
3. Restart PHP: `service php-fpm restart`

## 📞 Support Resources

- GitHub: [Repository URL]
- Documentation: See COMPLETE_DOCUMENTATION.md
- Frontend Guide: See FRONTEND_IMPLEMENTATION.md
- API Docs: See COMPLETE_DOCUMENTATION.md

## ✅ Before Going Live

- [ ] Update database credentials
- [ ] Set strong admin password
- [ ] Configure WebSocket URL (production domain)
- [ ] Enable HTTPS/SSL
- [ ] Configure firewall (allow ports 80, 443, 2346)
- [ ] Setup database backups
- [ ] Test all features
- [ ] Monitor error logs
- [ ] Test on mobile devices
- [ ] Verify email configuration
- [ ] Setup monitoring/alerts
- [ ] Test file uploads
- [ ] Verify Gzip compression
- [ ] Check performance (load testing)
- [ ] Document any customizations

---

**Last Updated**: 2024
**Version**: 1.0.0
**Support**: [Contact Information]
