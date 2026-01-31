# SchoolHub Project Structure

## 📁 Complete Directory Layout

```
SchoolHub/
│
├── 📂 app/                          # Application Code
│   ├── 📂 Http/
│   │   ├── 📂 Controllers/
│   │   │   └── 📂 Api/
│   │   │       ├── controllers.php
│   │   │       ├── SubscriptionController.php
│   │   │       ├── WebhookController.php
│   │   │       └── ExamsController.php
│   │   ├── 📂 Middleware/
│   │   │   └── TenantMiddleware.php
│   │   └── 📂 Requests/
│   │
│   ├── 📂 Models/
│   │   ├── models.php
│   │   ├── Tenant.php
│   │   ├── SubscriptionPlan.php
│   │   └── 📂 Exams/
│   │       └── ExamModels.php
│   │
│   ├── 📂 Services/
│   │   ├── 📂 Fees/
│   │   │   ├── FeeService.php
│   │   │   ├── InvoiceService.php
│   │   │   ├── PaymentPlanService.php
│   │   │   └── BalanceService.php
│   │   ├── 📂 Exams/
│   │   │   └── ExamService.php
│   │   ├── 📂 Payments/
│   │   │   └── DuplicateDetectionService.php
│   │   ├── 📂 Security/
│   │   │   ├── TenantIsolationService.php
│   │   │   └── AuthorizationService.php
│   │   ├── 📂 Subscription/
│   │   │   └── SubscriptionService.php
│   │   ├── 📂 PaymentGateways/
│   │   │   └── payment_gateways.php
│   │   └── 📂 Reports/
│   │       └── reporting_services.php
│   │
│   ├── 📂 Events/
│   ├── 📂 Listeners/
│   ├── 📂 Jobs/
│   ├── 📂 Exceptions/
│   └── 📂 Providers/
│
├── 📂 bootstrap/                    # Bootstrap Files
│   └── cache/
│
├── 📂 config/                       # Configuration Files
│   ├── app.php
│   └── database.php
│
├── 📂 database/                     # Database Files
│   ├── 📂 migrations/
│   │   ├── database_migrations.php
│   │   └── saas_migrations.php
│   ├── 📂 seeders/
│   └── 📂 factories/
│
├── 📂 public/                       # Public Assets
│   ├── 📂 images/
│   │   ├── icon-192x192.png
│   │   ├── icon-512x512.png
│   │   └── manifest.json
│   ├── 📂 css/
│   ├── 📂 js/
│   └── service-worker.js
│
├── 📂 resources/                    # Frontend Resources
│   ├── 📂 js/
│   │   ├── app.js
│   │   ├── pwa-init.js
│   │   ├── 📂 Pages/
│   │   │   ├── 📂 Admin/
│   │   │   │   └── Dashboard.vue
│   │   │   ├── 📂 Mobile/
│   │   │   │   └── MobileApp.vue
│   │   │   ├── 📂 Fees/
│   │   │   │   └── frontend_components.vue
│   │   │   └── 📂 Exams/
│   │   └── 📂 components/
│   ├── 📂 views/
│   │   └── app.blade.php
│   └── 📂 css/
│       └── app.css
│
├── 📂 routes/                       # Route Definitions
│   ├── web.php
│   ├── api.php
│   └── channels.php
│
├── 📂 storage/                      # Application Storage
│   ├── 📂 logs/
│   ├── 📂 app/
│   └── 📂 framework/
│
├── 📂 tests/                        # Test Suite
│   ├── 📂 Feature/
│   │   └── 📂 Fees/
│   │       └── tests.php
│   └── 📂 Unit/
│
├── 📄 .env.example                  # Environment Template
├── 📄 .gitignore                    # Git Ignore File
├── 📄 composer.json                 # PHP Dependencies
├── 📄 package.json                  # Node Dependencies
├── 📄 vite.config.js                # Vite Configuration
├── 📄 docker-compose.yml            # Docker Compose
├── 📄 Dockerfile                    # Docker Image
├── 📄 README.md                     # Project README
├── 📄 QUICK_START.md                # Quick Start Guide
├── 📄 SETUP_INSTRUCTIONS.md         # Detailed Setup
├── 📄 PWA_SETUP_GUIDE.md            # PWA Documentation
└── 📄 PROJECT_STRUCTURE.md          # This File
```

## 📋 File Descriptions

### Application Layer (`app/`)

#### Controllers (`app/Http/Controllers/Api/`)
- **controllers.php**: Base API controller definitions
- **SubscriptionController.php**: Subscription management endpoints
- **WebhookController.php**: Payment gateway webhooks
- **ExamsController.php**: Exam management endpoints

#### Models (`app/Models/`)
- **models.php**: Core model definitions
- **Tenant.php**: Multi-tenant school model
- **SubscriptionPlan.php**: Subscription plan model
- **ExamModels.php**: Exam-related models

#### Services (`app/Services/`)

**Fees Module**:
- **FeeService.php**: Fee structure management
- **InvoiceService.php**: Invoice creation and management
- **PaymentPlanService.php**: Payment plan logic
- **BalanceService.php**: Student balance calculations

**Exams Module**:
- **ExamService.php**: Exam management and scheduling

**Payments**:
- **DuplicateDetectionService.php**: Prevent duplicate transactions

**Security**:
- **TenantIsolationService.php**: Enforce data isolation
- **AuthorizationService.php**: Role-based access control

**Subscription**:
- **SubscriptionService.php**: Subscription lifecycle management

**Payment Gateways**:
- **payment_gateways.php**: Stripe, M-Pesa, Bank API integration

**Reports**:
- **reporting_services.php**: Financial and academic reports

### Database Layer (`database/`)

#### Migrations (`database/migrations/`)
- **database_migrations.php**: Core database schema
- **saas_migrations.php**: Multi-tenancy tables

#### Seeders (`database/seeders/`)
- Sample data for testing

#### Factories (`database/factories/`)
- Model factories for testing

### Frontend Layer (`resources/`)

#### JavaScript (`resources/js/`)
- **app.js**: Main Vue 3 application entry
- **pwa-init.js**: PWA initialization script

#### Pages (`resources/js/Pages/`)
- **Admin/Dashboard.vue**: Admin dashboard
- **Mobile/MobileApp.vue**: Mobile-optimized layout
- **Fees/frontend_components.vue**: Fees management UI
- **Exams/**: Exam management components

#### Views (`resources/views/`)
- **app.blade.php**: Main Laravel blade template

### Configuration (`config/`)
- **app.php**: Application configuration
- **database.php**: Database configuration

### Public Assets (`public/`)
- **manifest.json**: PWA web app manifest
- **service-worker.js**: Service worker for offline support
- **images/**: App icons and images

### Routes (`routes/`)
- **web.php**: Web routes
- **api.php**: API routes
- **channels.php**: Broadcasting channels

### Testing (`tests/`)
- **Feature/**: Feature tests
- **Unit/**: Unit tests

## 🔧 Configuration Files

### Root Configuration Files

| File | Purpose |
|------|---------|
| `.env.example` | Environment variables template |
| `.gitignore` | Git ignore patterns |
| `composer.json` | PHP dependencies |
| `package.json` | Node.js dependencies |
| `vite.config.js` | Vite build configuration |
| `docker-compose.yml` | Docker services |
| `Dockerfile` | Docker image definition |

### Documentation Files

| File | Purpose |
|------|---------|
| `README.md` | Project overview |
| `QUICK_START.md` | 5-minute setup guide |
| `SETUP_INSTRUCTIONS.md` | Detailed setup guide |
| `PWA_SETUP_GUIDE.md` | PWA configuration |
| `PROJECT_STRUCTURE.md` | This file |

## 🚀 Getting Started

### 1. Clone Repository
```bash
git clone https://github.com/yourusername/schoolhub.git
cd schoolhub
```

### 2. Install Dependencies
```bash
composer install
npm install
```

### 3. Setup Environment
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Configure Database
Edit `.env` and set database credentials

### 5. Run Migrations
```bash
php artisan migrate
php artisan db:seed
```

### 6. Start Development
```bash
php artisan serve
npm run dev
```

## 📚 Key Files to Understand

### For Backend Development
1. `app/Services/` - Business logic
2. `app/Http/Controllers/Api/` - API endpoints
3. `database/migrations/` - Database schema
4. `routes/api.php` - API routes

### For Frontend Development
1. `resources/js/Pages/` - Vue pages
2. `resources/js/components/` - Vue components
3. `resources/css/` - Stylesheets
4. `vite.config.js` - Build configuration

### For PWA Development
1. `public/manifest.json` - PWA manifest
2. `public/service-worker.js` - Service worker
3. `resources/js/pwa-init.js` - PWA initialization

### For Multi-Tenancy
1. `app/Models/Tenant.php` - Tenant model
2. `app/Http/Middleware/TenantMiddleware.php` - Tenant middleware
3. `app/Services/Security/TenantIsolationService.php` - Data isolation

## 🔄 Development Workflow

### Adding a New Feature

1. **Create Migration**
   ```bash
   php artisan make:migration create_feature_table
   ```

2. **Create Model**
   ```bash
   php artisan make:model Feature
   ```

3. **Create Controller**
   ```bash
   php artisan make:controller Api/FeatureController
   ```

4. **Create Service**
   ```bash
   # Create in app/Services/Feature/FeatureService.php
   ```

5. **Create Vue Component**
   ```bash
   # Create in resources/js/Pages/Feature.vue
   ```

6. **Add Routes**
   ```php
   // In routes/api.php
   Route::apiResource('features', FeatureController::class);
   ```

## 📦 Dependencies

### PHP Packages (composer.json)
- Laravel Framework
- Inertia.js
- Stripe SDK
- Spatie Packages
- Excel & PDF generation

### Node Packages (package.json)
- Vue 3
- Inertia.js Vue adapter
- Tailwind CSS
- Vite
- Chart.js

## 🔐 Security Considerations

- Multi-tenant data isolation
- CSRF protection
- Rate limiting
- SQL injection prevention
- XSS protection
- HTTPS requirement for PWA

## 📊 Database Tables

### Core Tables
- `tenants` - Schools
- `users` - User accounts
- `students` - Student records
- `subscriptions` - Active subscriptions

### Fees Module
- `fee_structures` - Fee configuration
- `invoices` - Student invoices
- `payments` - Payment records
- `payment_methods` - Payment methods
- `ledgers` - Financial ledgers

### Exams Module
- `subjects` - Academic subjects
- `exams` - Exam records
- `marks` - Student marks
- `report_cards` - Academic reports
- `rankings` - Student rankings

---

**Last Updated**: January 2026  
**Version**: 1.0
'''
