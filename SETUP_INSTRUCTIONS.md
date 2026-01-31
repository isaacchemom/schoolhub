# SchoolHub - Complete Setup Instructions

## 📋 Table of Contents

1. [Prerequisites](#prerequisites)
2. [Local Development Setup](#local-development-setup)
3. [Docker Setup](#docker-setup)
4. [Database Configuration](#database-configuration)
5. [Environment Variables](#environment-variables)
6. [Running the Application](#running-the-application)
7. [Deployment](#deployment)
8. [Troubleshooting](#troubleshooting)

## Prerequisites

### System Requirements

- **PHP**: 8.2 or higher
- **Node.js**: 18 or higher
- **Composer**: Latest version
- **MySQL**: 8.0 or PostgreSQL 12+
- **Redis**: 6.0 or higher
- **Git**: Latest version

### Installation Commands

#### macOS (using Homebrew)

```bash
# Install PHP
brew install php@8.2
brew link php@8.2

# Install Node.js
brew install node

# Install Composer
brew install composer

# Install MySQL
brew install mysql
brew services start mysql

# Install Redis
brew install redis
brew services start redis
```

#### Ubuntu/Debian

```bash
# Update package manager
sudo apt-get update

# Install PHP and extensions
sudo apt-get install php8.2 php8.2-fpm php8.2-mysql php8.2-redis php8.2-gd php8.2-zip php8.2-mbstring

# Install Node.js
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt-get install nodejs

# Install Composer
curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer

# Install MySQL
sudo apt-get install mysql-server

# Install Redis
sudo apt-get install redis-server
```

#### Windows

1. Download and install PHP 8.2 from https://windows.php.net/
2. Download and install Node.js from https://nodejs.org/
3. Download and install Composer from https://getcomposer.org/
4. Download and install MySQL from https://dev.mysql.com/downloads/mysql/
5. Download and install Redis from https://github.com/microsoftarchive/redis/releases

## Local Development Setup

### Step 1: Clone the Repository

```bash
git clone https://github.com/yourusername/schoolhub.git
cd schoolhub
```

### Step 2: Install PHP Dependencies

```bash
composer install
```

### Step 3: Install Node Dependencies

```bash
npm install
```

### Step 4: Setup Environment File

```bash
cp .env.example .env
php artisan key:generate
```

### Step 5: Configure Database

Edit `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=schoolhub
DB_USERNAME=root
DB_PASSWORD=your_password
```

### Step 6: Create Database

```bash
# Using MySQL
mysql -u root -p -e "CREATE DATABASE schoolhub;"

# Or using Laravel
php artisan db:create
```

### Step 7: Run Migrations

```bash
php artisan migrate
```

### Step 8: Seed Database (Optional)

```bash
php artisan db:seed
```

### Step 9: Create Storage Link

```bash
php artisan storage:link
```

### Step 10: Build Frontend Assets

```bash
# Development
npm run dev

# Production
npm run build
```

### Step 11: Start Development Server

```bash
# Terminal 1: Start Laravel server
php artisan serve

# Terminal 2: Start Vite dev server
npm run dev

# Terminal 3: Start Redis (if needed)
redis-server

# Terminal 4: Start Queue Worker (if needed)
php artisan queue:work
```

Access the application at `http://localhost:8000`

## Docker Setup

### Using Docker Compose

```bash
# Start all services
docker-compose up -d

# Wait for services to be ready
docker-compose exec app php artisan migrate
docker-compose exec app php artisan db:seed

# View logs
docker-compose logs -f app

# Stop services
docker-compose down
```

### Docker Service URLs

- **Application**: http://localhost:8000
- **MySQL**: localhost:3306
- **Redis**: localhost:6379
- **Node Dev Server**: http://localhost:5173

## Database Configuration

### MySQL Setup

```bash
# Login to MySQL
mysql -u root -p

# Create database
CREATE DATABASE schoolhub;

# Create user
CREATE USER 'schoolhub'@'localhost' IDENTIFIED BY 'password';

# Grant privileges
GRANT ALL PRIVILEGES ON schoolhub.* TO 'schoolhub'@'localhost';
FLUSH PRIVILEGES;

# Exit
EXIT;
```

### PostgreSQL Setup

```bash
# Login to PostgreSQL
psql -U postgres

# Create database
CREATE DATABASE schoolhub;

# Create user
CREATE USER schoolhub WITH PASSWORD 'password';

# Grant privileges
GRANT ALL PRIVILEGES ON DATABASE schoolhub TO schoolhub;

# Exit
\q
```

### Run Migrations

```bash
# Run all migrations
php artisan migrate

# Rollback last migration
php artisan migrate:rollback

# Refresh database
php artisan migrate:refresh

# Seed database
php artisan db:seed
```

## Environment Variables

### Essential Variables

```env
# Application
APP_NAME="SchoolHub"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=schoolhub
DB_USERNAME=root
DB_PASSWORD=

# Redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Mail
MAIL_MAILER=log
MAIL_HOST=localhost
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
```

### Stripe Configuration

```env
STRIPE_PUBLIC_KEY=pk_test_...
STRIPE_SECRET_KEY=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

### M-Pesa Configuration

```env
MPESA_CONSUMER_KEY=your_key
MPESA_CONSUMER_SECRET=your_secret
MPESA_SHORTCODE=your_shortcode
MPESA_PASSKEY=your_passkey
```

### PWA Configuration

```env
PWA_ENABLED=true
PWA_NAME="SchoolHub"
PWA_SHORT_NAME="SchoolHub"
PWA_THEME_COLOR=#2196F3
```

## Running the Application

### Development Mode

```bash
# Terminal 1: Laravel server
php artisan serve

# Terminal 2: Vite dev server
npm run dev

# Terminal 3: Queue worker (optional)
php artisan queue:work

# Terminal 4: Redis (if needed)
redis-server
```

### Production Mode

```bash
# Build frontend
npm run build

# Clear caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Optimize application
php artisan optimize
php artisan config:cache
php artisan route:cache

# Run migrations
php artisan migrate --force

# Start application
php artisan serve --host=0.0.0.0 --port=8000
```

## Deployment

### AWS Deployment

1. **Create EC2 Instance**:
```bash
# Connect to instance
ssh -i your-key.pem ubuntu@your-instance-ip

# Update system
sudo apt-get update && sudo apt-get upgrade -y

# Install dependencies
sudo apt-get install -y php8.2-fpm php8.2-mysql php8.2-redis \
  nodejs npm mysql-server redis-server nginx git composer
```

2. **Clone Repository**:
```bash
git clone https://github.com/yourusername/schoolhub.git
cd schoolhub
```

3. **Setup Application**:
```bash
composer install --no-dev --optimize-autoloader
npm install
npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --force
```

4. **Configure Nginx**:
```bash
sudo nano /etc/nginx/sites-available/schoolhub
```

Add configuration:
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /home/ubuntu/schoolhub/public;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

5. **Enable Site**:
```bash
sudo ln -s /etc/nginx/sites-available/schoolhub /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

### Heroku Deployment

```bash
# Install Heroku CLI
brew tap heroku/brew && brew install heroku

# Login to Heroku
heroku login

# Create app
heroku create schoolhub

# Add databases
heroku addons:create heroku-postgresql:standard-0
heroku addons:create heroku-redis:premium-0

# Set environment variables
heroku config:set APP_KEY=$(php artisan key:generate --show)

# Deploy
git push heroku main

# Run migrations
heroku run php artisan migrate

# View logs
heroku logs --tail
```

### SSL Certificate (Let's Encrypt)

```bash
# Install Certbot
sudo apt-get install certbot python3-certbot-nginx

# Generate certificate
sudo certbot certonly --nginx -d your-domain.com

# Auto-renewal
sudo systemctl enable certbot.timer
sudo systemctl start certbot.timer
```

## Troubleshooting

### Common Issues

#### 1. Composer Install Fails

```bash
# Clear composer cache
composer clear-cache

# Update composer
composer self-update

# Try install again
composer install
```

#### 2. Database Connection Error

```bash
# Check MySQL is running
sudo systemctl status mysql

# Check Redis is running
redis-cli ping

# Test database connection
php artisan tinker
DB::connection()->getPdo()
```

#### 3. Permission Denied Errors

```bash
# Fix storage permissions
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

#### 4. Node Modules Issues

```bash
# Clear npm cache
npm cache clean --force

# Remove node_modules
rm -rf node_modules package-lock.json

# Reinstall
npm install
```

#### 5. Service Worker Not Registering

```bash
# Ensure HTTPS is enabled
# Check manifest.json exists
# Verify service-worker.js is accessible
# Check browser console for errors
```

### Debug Mode

```bash
# Enable debug mode in .env
APP_DEBUG=true

# View logs
tail -f storage/logs/laravel.log

# Use Telescope
php artisan telescope:install
php artisan migrate
# Visit http://localhost:8000/telescope
```

## Next Steps

1. Configure payment gateways (Stripe, M-Pesa)
2. Setup email notifications
3. Configure AWS S3 for file storage
4. Setup SSL certificate
5. Configure domain name
6. Deploy to production
7. Setup monitoring and logging
8. Configure backups

## Support

- **Documentation**: https://docs.schoolhub.io
- **API Reference**: https://api.schoolhub.io/docs
- **GitHub Issues**: https://github.com/yourusername/schoolhub/issues
- **Email**: support@schoolhub.io

---

**Last Updated**: January 2026  
**Version**: 1.0
'''
