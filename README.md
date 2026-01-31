# SchoolHub - Multi-Tenant School ERP SaaS Platform

A comprehensive, production-ready Laravel + Vue 3 + Inertia.js application for managing schools with complete Fees and Exams modules, PWA support, and multi-tenant architecture.

## 🚀 Quick Start

### Prerequisites

- PHP 8.2+
- Composer
- Node.js 18+
- MySQL 8.0+ or PostgreSQL
- Redis 6.0+
- Git

### Installation

1. **Clone the repository**:
```bash
git clone https://github.com/yourusername/schoolhub.git
cd schoolhub
```

2. **Install PHP dependencies**:
```bash
composer install
```

3. **Install Node dependencies**:
```bash
npm install
```

4. **Setup environment**:
```bash
cp .env.example .env
php artisan key:generate
```

5. **Configure database** in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=schoolhub
DB_USERNAME=root
DB_PASSWORD=
```

6. **Run migrations**:
```bash
php artisan migrate
php artisan db:seed
```

7. **Create storage link**:
```bash
php artisan storage:link
```

8. **Build frontend assets**:
```bash
npm run dev  # Development
npm run build  # Production
```

9. **Start development server**:
```bash
php artisan serve
```

Access the application at `http://localhost:8000`

## 📁 Project Structure

```
SchoolHub/
├── app/
│   ├── Http/
│   │   ├── Controllers/      # API Controllers
│   │   ├── Middleware/       # Custom Middleware
│   │   └── Requests/         # Form Requests
│   ├── Models/               # Eloquent Models
│   ├── Services/             # Business Logic
│   │   ├── Fees/
│   │   ├── Exams/
│   │   ├── Payments/
│   │   ├── Security/
│   │   └── Subscription/
│   ├── Events/               # Event Classes
│   ├── Listeners/            # Event Listeners
│   ├── Jobs/                 # Queued Jobs
│   └── Providers/            # Service Providers
├── database/
│   ├── migrations/           # Database Migrations
│   ├── seeders/              # Database Seeders
│   └── factories/            # Model Factories
├── resources/
│   ├── js/
│   │   ├── Pages/            # Vue Pages
│   │   │   ├── Admin/
│   │   │   ├── Mobile/
│   │   │   ├── Fees/
│   │   │   └── Exams/
│   │   ├── components/       # Vue Components
│   │   ├── app.js            # Main App Entry
│   │   └── pwa-init.js       # PWA Initialization
│   ├── views/
│   │   ├── app.blade.php     # Main Layout
│   │   └── offline.html      # Offline Page
│   └── css/
│       └── app.css           # Global Styles
├── routes/
│   ├── web.php               # Web Routes
│   ├── api.php               # API Routes
│   └── channels.php          # Broadcasting Routes
├── public/
│   ├── manifest.json         # PWA Manifest
│   ├── service-worker.js     # Service Worker
│   └── images/               # App Icons
├── config/                   # Configuration Files
├── storage/                  # Application Storage
├── tests/                    # Test Suite
├── bootstrap/                # Bootstrap Files
├── composer.json             # PHP Dependencies
├── package.json              # Node Dependencies
├── vite.config.js            # Vite Configuration
└── README.md                 # This File
```

## 🔧 Configuration

### Database Setup

```bash
# Create database
mysql -u root -p -e "CREATE DATABASE schoolhub;"

# Run migrations
php artisan migrate

# Seed sample data
php artisan db:seed
```

### Stripe Configuration

1. Get API keys from Stripe Dashboard
2. Add to `.env`:
```env
STRIPE_PUBLIC_KEY=pk_test_...
STRIPE_SECRET_KEY=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

### M-Pesa Configuration

1. Get credentials from M-Pesa Developer Portal
2. Add to `.env`:
```env
MPESA_CONSUMER_KEY=your_key
MPESA_CONSUMER_SECRET=your_secret
MPESA_SHORTCODE=your_shortcode
MPESA_PASSKEY=your_passkey
```

### Redis Configuration

```bash
# Start Redis
redis-server

# Or using Docker
docker run -d -p 6379:6379 redis:latest
```

## 🗄️ Database Schema

### Core Tables

- `tenants` - School/Organization records
- `subscription_plans` - Subscription tiers
- `subscriptions` - Active subscriptions
- `users` - User accounts
- `students` - Student records
- `fee_structures` - Fee configuration
- `invoices` - Student invoices
- `payments` - Payment records
- `subjects` - Academic subjects
- `exams` - Exam configuration
- `marks` - Student marks
- `report_cards` - Academic reports
- `rankings` - Student rankings

## 🔌 API Endpoints

### Authentication
- `POST /api/auth/login` - Login
- `POST /api/auth/logout` - Logout
- `POST /api/auth/register` - Register

### Subscriptions
- `GET /api/subscriptions/plans` - Get available plans
- `POST /api/subscriptions` - Create subscription
- `GET /api/subscriptions/current` - Get current subscription
- `POST /api/subscriptions/upgrade` - Upgrade plan

### Students
- `GET /api/students` - List students
- `POST /api/students` - Create student
- `GET /api/students/{id}` - Get student details
- `PUT /api/students/{id}` - Update student

### Fees
- `GET /api/invoices` - List invoices
- `POST /api/invoices` - Create invoice
- `POST /api/payments` - Record payment
- `GET /api/students/{id}/balance` - Get student balance

### Exams
- `GET /api/exams` - List exams
- `POST /api/exams` - Create exam
- `POST /api/marks` - Record marks
- `GET /api/report-cards` - List report cards
- `POST /api/rankings/calculate` - Calculate rankings

## 📱 PWA Features

### Installation

**Android**:
1. Open app in Chrome
2. Tap menu (⋮)
3. Select "Install app"

**iOS**:
1. Open app in Safari
2. Tap Share
3. Select "Add to Home Screen"

### Offline Support

The app works offline with automatic sync when back online:
- View cached data
- Queue payments and marks
- Auto-sync when connected

### Push Notifications

Enable notifications for:
- New invoices
- Payment confirmations
- Exam results
- Important announcements

## 🧪 Testing

```bash
# Run all tests
php artisan test

# Run specific test file
php artisan test tests/Feature/FeesTest.php

# Run with coverage
php artisan test --coverage
```

## 🚀 Deployment

### Using Docker

```bash
docker-compose up -d
docker-compose exec app php artisan migrate
docker-compose exec app php artisan db:seed
```

### Using AWS

1. Create EC2 instance (t3.medium)
2. Create RDS MySQL database
3. Create ElastiCache Redis cluster
4. Deploy application
5. Configure SSL certificate

### Using Heroku

```bash
heroku create schoolhub
heroku addons:create heroku-postgresql:standard-0
heroku addons:create heroku-redis:premium-0
git push heroku main
heroku run php artisan migrate
```

## 📊 Performance

- Service worker caching
- Database query optimization
- Redis caching
- Asset compression
- Image optimization
- Lazy loading

## 🔐 Security

- HTTPS required
- CSRF protection
- Rate limiting
- SQL injection prevention
- XSS protection
- CORS configuration
- Multi-tenant isolation

## 📚 Documentation

- [Setup Guide](./docs/SETUP.md)
- [API Documentation](./docs/API.md)
- [PWA Guide](./docs/PWA.md)
- [Architecture](./docs/ARCHITECTURE.md)
- [Deployment](./docs/DEPLOYMENT.md)

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## 📄 License

This project is proprietary software. All rights reserved.

## 👥 Support

- Email: support@schoolhub.io
- Documentation: https://docs.schoolhub.io
- Issues: https://github.com/yourusername/schoolhub/issues

## 🎯 Roadmap

- [ ] Attendance Module
- [ ] Hostel Management
- [ ] Transport Management
- [ ] Mobile App (iOS/Android)
- [ ] Advanced Analytics
- [ ] SMS Notifications
- [ ] Email Campaigns
- [ ] Parent Portal

---

**Created by**: Manus AI  
**Version**: 1.0  
**Last Updated**: January 2026
'''
