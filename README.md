# JCM-SIR

![CI](https://github.com/andrisuryanto/jcm-sir/actions/workflows/ci.yml/badge.svg)

Aplikasi internal JCM-SIR (Laravel + Inertia + React).

## Development

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run dev
```

## Testing

```bash
php artisan test
```
