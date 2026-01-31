# SchoolHub - Quick Start Guide

## ⚡ 5-Minute Setup

### Prerequisites
- PHP 8.2+
- Node.js 18+
- Composer
- MySQL 8.0+

### Step 1: Clone & Install

```bash
git clone https://github.com/yourusername/schoolhub.git
cd schoolhub
composer install
npm install
```

### Step 2: Configure

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env`:
```env
DB_DATABASE=schoolhub
DB_USERNAME=root
DB_PASSWORD=your_password
```

### Step 3: Database

```bash
mysql -u root -p -e "CREATE DATABASE schoolhub;"
php artisan migrate
php artisan db:seed
```

### Step 4: Run

```bash
# Terminal 1
php artisan serve

# Terminal 2
npm run dev
```

Visit: **http://localhost:8000**

## 🐳 Docker Quick Start

```bash
docker-compose up -d
docker-compose exec app php artisan migrate
docker-compose exec app php artisan db:seed
```

Visit: **http://localhost:8000**

## 📱 Test PWA

1. Open app in Chrome
2. Tap menu (⋮)
3. Select "Install app"
4. Open DevTools (F12)
5. Go to "Application" tab
6. Check Service Worker status

## 🔑 Default Credentials

- **Email**: admin@schoolhub.local
- **Password**: password

## 📚 Documentation

- [Setup Instructions](./SETUP_INSTRUCTIONS.md)
- [API Documentation](./docs/API.md)
- [PWA Setup](./PWA_SETUP_GUIDE.md)
- [Architecture](./docs/ARCHITECTURE.md)

## 🆘 Troubleshooting

### Port 8000 already in use?
```bash
php artisan serve --port=8001
```

### Database error?
```bash
php artisan migrate:fresh
php artisan db:seed
```

### Node modules issue?
```bash
rm -rf node_modules package-lock.json
npm install
```

## 🚀 Next Steps

1. Configure Stripe: Add keys to `.env`
2. Configure M-Pesa: Add credentials to `.env`
3. Setup email: Configure MAIL_* in `.env`
4. Deploy: Follow deployment guide

---

**Need help?** Check [SETUP_INSTRUCTIONS.md](./SETUP_INSTRUCTIONS.md)
'''
