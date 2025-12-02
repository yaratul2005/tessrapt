# Chatopia - Real-Time Social Networking Platform

## Overview
Chatopia is a modern, feature-rich social networking website designed to enable real-time communication between users. The platform supports both anonymous and registered users, featuring end-to-end encryption, WebSocket-based real-time messaging, and a comprehensive admin panel.

## Project Structure

```
Chatopia/
├── public/                 # Web server document root
│   ├── index.php          # Entry point
│   ├── css/               # Stylesheets
│   ├── js/                # JavaScript files
│   ├── images/            # Static images
│   └── uploads/           # User-generated content
├── src/
│   ├── Models/            # Data models
│   ├── Controllers/       # Request handlers
│   └── Views/             # Template files
├── config/                # Configuration files
├── storage/
│   ├── logs/              # Application logs
│   ├── cache/             # Cached data
│   └── uploads/           # User uploads
├── bin/                   # Executable scripts
├── tests/                 # Test files
├── composer.json          # PHP dependencies
└── README.md              # This file
```

## Features

### User Authentication
- **Anonymous Login**: Quick access with username and age
- **Full Registration**: Email-based account creation with secure password hashing
- **Session Management**: Secure PHP sessions with session ID regeneration

### Real-Time Chat
- **WebSocket Server**: Powered by Workerman for scalable connections
- **Chat Rooms**: Public group conversations
- **Private Messaging**: Secure one-on-one communication
- **Typing Indicators**: Real-time typing notifications
- **Online Status**: See who's currently online

### Security & Privacy
- **End-to-End Encryption**: E2EE using Web Crypto API
- **Bcrypt Password Hashing**: Industry-standard password security
- **Input Validation**: Protection against XSS and injection attacks
- **CSRF Protection**: Token-based protection

### Admin Panel
- **User Management**: Ban/unban users, view reports
- **Content Moderation**: Message filtering and approval
- **Site Customization**: Theme system, color schemes, logo
- **Analytics**: User statistics and activity monitoring

### Frontend
- **Responsive Design**: Mobile-first approach, works on all devices
- **Dark/Light Mode**: User preference customization
- **Modern UI/UX**: Glass morphism effects, smooth animations
- **Accessibility**: WCAG compliant

## Installation

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Composer
- Node.js (for frontend asset compilation)

### Setup Steps

1. **Install Dependencies**
```bash
composer install
```

2. **Create Database**
```bash
# Use phpMyAdmin or MySQL CLI
CREATE DATABASE chatopia;
```

3. **Import Schema**
```bash
mysql -u root -p chatopia < schema.sql
```

4. **Configure Environment**
Copy `config/database.example.php` to `config/database.php` and update with your credentials.

5. **Start WebSocket Server**
```bash
composer start-websocket
```

6. **Configure Web Server**
Point your document root to the `public/` directory.

## Configuration

### Database Configuration (`config/database.php`)
```php
return [
    'host' => 'localhost',
    'database' => 'chatopia',
    'username' => 'chatopia_user',
    'password' => 'secure_password',
    'charset' => 'utf8mb4'
];
```

### WebSocket Server (`config/websocket.php`)
```php
return [
    'host' => '0.0.0.0',
    'port' => 2346,
    'processes' => 4
];
```

## Development

### Running Tests
```bash
vendor/bin/phpunit
```

### Building Frontend Assets
```bash
npm run build
```

### Starting Development Server
```bash
composer start-websocket
# In another terminal:
php -S localhost:8000 -t public/
```

## Deployment

### Shared Hosting
1. Upload files via SFTP
2. Configure database on hosting provider
3. Set environment variables
4. Configure WebSocket (if supported)

### Production Optimization
- Enable OPcache in php.ini
- Configure Gzip compression in .htaccess
- Set proper cache headers for static assets
- Minimize CSS and JavaScript

## Security Considerations

1. **Keep dependencies updated**: Run `composer update` regularly
2. **Use HTTPS**: Always use SSL/TLS in production
3. **Database backups**: Implement regular backup strategy
4. **Log monitoring**: Review security logs regularly
5. **Rate limiting**: Implement for login attempts

## Performance Optimization

- Database query indexing
- OPcache caching
- Frontend asset minification
- Gzip compression
- File-based caching for frequently accessed data

## License
MIT License

## Contributing
Contributions are welcome! Please follow the PSR-12 coding standard.

## Support
For issues and questions, please open an issue on GitHub.
