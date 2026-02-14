# Local Environment Setup

## Prerequisites
- PHP 8.1 or higher
- Composer
- Docker and Docker Compose
- Symfony CLI (optional but recommended)

## Setup Steps

1. **Install dependencies:**
   ```bash
   composer install
   ```

2. **Start MySQL using Docker:**
   ```bash
   docker compose up -d
   ```

   This will start MySQL 8.0.45 with the following default credentials:
   - Host: `127.0.0.1:3306`
   - Database: `app`
   - User: `app`
   - Password: `!ChangeMe!`
   - Root password: `root_password`

   You can customize these by setting environment variables or creating a `.env.local` file:
   ```bash
   MYSQL_VERSION=8.0.45
   MYSQL_ROOT_PASSWORD=root_password
   MYSQL_DB=app
   MYSQL_USER=app
   MYSQL_PASSWORD=!ChangeMe!
   ```

3. **Configure environment variables:**
   - The default `.env` file is already configured to connect to the Docker MySQL instance
   - If needed, copy `.env` to `.env.local` for custom configuration
   - Default `DATABASE_URL`:
     ```
     DATABASE_URL="mysql://app:!ChangeMe!@127.0.0.1:3306/app?serverVersion=8.0.45&charset=utf8mb4"
     ```

4. **Generate JWT authentication keys:**
   ```bash
   php bin/console lexik:jwt:generate-keypair
   ```

   This creates two files:
   - `config/jwt/private.pem` - Private key for signing tokens
   - `config/jwt/public.pem` - Public key for verifying tokens

   **Note:** These keys are required for authentication to work. The JWT passphrase is already configured in `.env`:
   ```
   JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
   JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
   JWT_PASSPHRASE=b4db3425daae5d9ec34652727dd3fe469a6349dacf97a0e5603fb48a6061e210
   ```

5. **Create and migrate the database:**
   ```bash
   symfony console doctrine:database:create
   symfony console doctrine:migrations:migrate
   ```
   Or without Symfony CLI:
   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```

6. **Start the development server:**
   ```bash
   symfony server:start
   ```
   Or use PHP built-in server:
   ```bash
   php -S localhost:8000 -t public/
   ```

## Stopping the Environment

Stop the Docker MySQL container:
```bash
docker compose down
```

To also remove the database volume:
```bash
docker compose down -v
```

# Manual Testing

## API Endpoints

### 1. Create User (POST)
```bash
curl -X POST http://localhost:8000/v1/api/users/ \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password123",
    "role": "user"
  }'
```

### 2. Login
```bash
curl -X POST http://localhost:8000/v1/api/login_check \
  -H "Content-Type: application/json" \
  -d '{
    "username": "test@example.com",
    "password": "password123"
  }'
```
Save the returned `token` for authenticated requests.

### 3. Get User (GET)
```bash
curl -X GET http://localhost:8000/v1/api/users/{id} \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### 4. Update User (PUT)
```bash
curl -X PUT http://localhost:8000/v1/api/users/{id} \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "updated@example.com",
    "password": "newpassword123",
    "role": "admin"
  }'
```

### 5. Delete User (DELETE)
```bash
curl -X DELETE http://localhost:8000/v1/api/users/{id} \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

## Testing Different Scenarios

### Valid User Creation
- Email must be valid format
- Password is required
- Role must be one of: `user`, `admin`

### Invalid Requests
Test validation by sending invalid data:
```bash
# Missing required fields
curl -X POST http://localhost:8000/v1/api/users/ \
  -H "Content-Type: application/json" \
  -d '{"email": "test@example.com"}'

# Invalid email format
curl -X POST http://localhost:8000/v1/api/users/ \
  -H "Content-Type: application/json" \
  -d '{
    "email": "invalid-email",
    "password": "password123",
    "role": "user"
  }'
```

### Authentication Testing
```bash
# Without token (should fail)
curl -X GET http://localhost:8000/v1/api/users/1

# With invalid token (should fail)
curl -X GET http://localhost:8000/v1/api/users/1 \
  -H "Authorization: Bearer invalid_token"
```

# Automated Testing

## Setup Test Environment

Run the following to allow app user to create test database:
```bash
docker compose exec database mysql -uroot -p"${MYSQL_ROOT_PASSWORD:-root_password}" -e "
CREATE DATABASE IF NOT EXISTS app_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON app_test.* TO 'app'@'%';
FLUSH PRIVILEGES;
"
```

Create and migrate test database:
```bash
symfony console --env=test doctrine:database:create
symfony console --env=test doctrine:migrations:migrate
```

## Run Tests
```bash
symfony php ./vendor/bin/phpunit
```
