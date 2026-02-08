## 🚀 Quick Start

### Prerequisites
- Docker (20.10+)
- Docker Compose (2.0+)

### Setup Steps

1. **Clone the repository:**
   ```bash
   git clone https://github.com/error17191/orders-task-tocaan
   cd orders-task-tocaan
   ```

2. **Copy environment file:**
   ```bash
   cp .env.example .env
   ```

3. **Start the services:**
   ```bash
   docker compose up -d
   ```

4. **Install PHP dependencies:**
   ```bash
   docker compose exec app composer install
   ```

5. **Generate application key:**
   ```bash
   docker compose exec app php artisan key:generate
   ```

6. **Run database migrations:**
   ```bash
   docker compose exec app php artisan migrate
   ```

7. **Set proper permissions:**
   ```bash
   docker compose exec app chown -R www-data:www-data /var/www/html
   docker compose exec app chmod -R 755 /var/www/html/storage
   docker compose exec app chmod -R 755 /var/www/html/bootstrap/cache
   ```

8. **Access your application:**
   - Application: http://localhost:8000
   - PostgreSQL: localhost:5432
   - Redis: localhost:6379
