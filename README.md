# Vending Machine (PHP)

A vending machine web app and REST API written in plain PHP 8.3 with MySQL, without a framework. It covers:
- product management (CRUD)
- inventory tracking
- purchase transactions
- session login with Admin and User roles
- a JWT-secured REST API

| | |
|---|---|
| **Stack** | PHP 8.3, MySQL 8 via PDO, `firebase/php-jwt`, PHPUnit 11 |
| **Demo accounts** | `admin / admin123` (Admin) · `user / user123` (User) |
| **Seed products** | Coke $3.99 · Pepsi $6.885 · Water $0.50 (10 of each) |

---

## Quick start (local)

Requirements: PHP ≥ 8.2 with `pdo_mysql`, `mbstring` and `openssl`; Composer; MySQL 8.

```bash
composer install
cp .env.example .env          # set DB_* and a JWT_SECRET of 32+ characters
mysql -u root -e "CREATE DATABASE vending CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root vending < database/schema.sql
mysql -u root vending < database/seed.sql
composer serve                # http://localhost:8000
composer test                 # PHPUnit (needs no database)
```

---

## Project structure

```
config/        config.php (.env), routes.php (route table), bootstrap.php (DI container wiring)
database/      schema.sql, seed.sql
public/        index.php front controller, router.php (built-in server), .htaccess, assets/
src/Core/      Database (PDO), Router + #[Route] attribute, Request/Response, View, Session,
               Csrf, SessionAuth/TokenAuth, Validator, JwtService, Kernel, Container
src/Repositories/  Product/User/Transaction repositories (+ interfaces for mocking)
src/Services/      PurchaseService (atomic purchase), ProductValidator
src/Controllers/   ProductsController, AuthController, TransactionsController, Api/*
src/Middleware/    auth, admin, guest, csrf, api.auth, api.admin
views/         layout, products CRUD + list + purchase, auth, transactions, errors
tests/Unit/    ProductsControllerTest, PurchaseServiceTest, ProductsApiControllerTest, RouterTest, ...
deploy/        nginx.conf, deploy.sh (VPS setup)
```

---

## 1. Database design

```
users (1) ──< transactions >── (1) products
```

**`users`**

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED | Primary key, auto-increment |
| `username` | VARCHAR(50) | UNIQUE |
| `password_hash` | VARCHAR(255) | Output of `password_hash()` |
| `role` | ENUM('admin','user') | Default `user` |
| `created_at`, `updated_at` | TIMESTAMP | |

**`products`**

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED | Primary key, auto-increment |
| `name` | VARCHAR(100) | UNIQUE |
| `price` | DECIMAL(10,3) | CHECK (price > 0). Three decimals because Pepsi costs $6.885 |
| `quantity_available` | INT UNSIGNED | UNSIGNED, so stock can never go negative |
| `created_at`, `updated_at` | TIMESTAMP | |

**`transactions`**

| Column | Type | Notes |
|---|---|---|
| `id` | INT UNSIGNED | Primary key, auto-increment |
| `user_id` | INT UNSIGNED | FK → `users.id`, ON DELETE CASCADE |
| `product_id` | INT UNSIGNED NULL | FK → `products.id`, ON DELETE SET NULL, so purchase history survives when a product is deleted |
| `product_name` | VARCHAR(100) | Snapshot of the name at purchase time |
| `quantity` | INT UNSIGNED | CHECK (quantity > 0) |
| `unit_price` | DECIMAL(10,3) | Snapshot of the price at purchase time |
| `total_price` | DECIMAL(12,3) | |
| `created_at` | TIMESTAMP | |

`transactions` has indexes on `user_id`, `product_id` and `created_at`. All tables use InnoDB, which provides foreign keys and row locks, with the utf8mb4 character set.

**Concurrency.** A purchase runs inside one DB transaction:
1. `SELECT … FOR UPDATE` locks the product row.
2. The stock check runs.
3. `UPDATE … SET quantity_available = quantity_available - ? WHERE quantity_available >= ?` decrements the stock.
4. The transaction row is inserted.
5. The DB transaction commits.

Any failure rolls back the whole purchase, so two buyers can never take the same last item.

---

## How each task is implemented

| # | Task | Where |
|---|---|---|
| 1 | DB setup | `database/schema.sql`, section above |
| 2 | PDO connection class + CRUD | `src/Core/Database.php`, `src/Repositories/*` (products, users, transactions) |
| 3 | Sessions + password hashing | `src/Core/SessionAuth.php`: `password_verify`, `session_regenerate_id`; `UserRepository::create` uses `password_hash`. Roles are Admin and User |
| 4 | RBAC from the session role | `src/Middleware/Middleware.php` (`auth`, `admin`), plus `requireRole()` inside controllers (defense in depth) |
| 5 | `ProductsController` CRUD | `src/Controllers/ProductsController.php` |
| 6 | Purchase function | `ProductsController::purchase()` → `src/Services/PurchaseService.php` (decrements stock and logs the transaction atomically) |
| 7 | CRUD views, Admin-only | `views/products/{create,edit,delete,show}.php`. Admin buttons are hidden for other users, and the routes return 403 for non-admins |
| 8 | List with pagination + sorting | `views/products/index.php`: clickable column headers (▲/▼), page links, per-page selector. The sort column is whitelisted in `ProductRepository` |
| 9 | Purchase view | `views/products/purchase.php`: product details, quantity input, live total, error messages |
| 10 | Routing | `config/routes.php` + `src/Core/Router.php` (`_method` override provides PUT/DELETE from HTML forms) |
| 11 | Attribute routing | `#[Route('/products/{id}-{slug}/purchase', …)]` on `ProductsController::purchaseForm/purchase`, registered via `Router::registerAttributes()`. An example URL is `/products/2-pepsi/purchase`. A wrong slug gets a 301 redirect to the canonical URL |
| 12 | Product validation | `src/Services/ProductValidator.php`: every field required, price > 0 with at most 3 decimals, quantity a whole number ≥ 0, name unique |
| 13 | Server + client validation | Server: errors and old input are re-rendered with HTTP 422. Client: HTML5 attributes plus `public/assets/app.js` show inline errors before submit |
| 14 | PHPUnit tests | `tests/Unit/` (90 tests, including pagination, validation edge cases, 403/401/404, out of stock, rollback) |
| 15 | DI + mocking | Controllers and services take interfaces in their constructors. Tests mock `ProductRepositoryInterface`, `PurchaseServiceInterface`, `AuthInterface`, `ViewInterface` and a fake `TransactionManagerInterface`, so no DB is needed |
| 16 | REST API | `src/Controllers/Api/*`, documented below |
| 17 | JWT auth | `src/Core/JwtService.php` (HS256, `exp`), `api.auth` / `api.admin` middleware |

---

## Web routes

| Method | URL | Access |
|---|---|---|
| GET | `/products?page=&per_page=&sort=id\|name\|price\|quantity_available&dir=asc\|desc` | public |
| GET | `/products/{id}` | public |
| GET / POST | `/products/create`, `/products` | Admin |
| GET / PUT | `/products/{id}/edit`, `/products/{id}` | Admin |
| GET / DELETE | `/products/{id}/delete`, `/products/{id}` | Admin |
| GET / POST | `/products/{id}-{slug}/purchase` *(attribute route)* | logged in |
| GET | `/transactions` | logged in (Admins see all, Users see their own) |
| GET/POST | `/login`, `/register`; POST `/logout` | |

Every POST, PUT and DELETE form carries a CSRF token.

---

## REST API

Every API request except login needs `Authorization: Bearer <token>`. Errors come back in this form:
```json
{"error": {"status": 422, "message": "The given data was invalid.", "fields": {"price": "Price must be greater than 0."}}}
```

| Method | Endpoint | Role | Success |
|---|---|---|---|
| POST | `/api/auth/login` `{username, password}` | – | 200 `{token, token_type, expires_in, user}` |
| GET | `/api/auth/me` | any | 200 |
| GET | `/api/products?page=&per_page=&sort=&dir=` | any | 200 `{data, meta}` |
| GET | `/api/products/{id}` | any | 200 |
| POST | `/api/products` `{name, price, quantity_available}` | admin | 201 |
| PUT | `/api/products/{id}` | admin | 200 |
| DELETE | `/api/products/{id}` | admin | 204 |
| POST | `/api/products/{id}/purchase` `{quantity}` | any | 201 receipt |
| GET | `/api/transactions`, `/api/transactions/{id}` | any (Admins see all, Users see their own) | 200 |

Error status codes:

| Status | Meaning |
|---|---|
| 401 | Missing, invalid or expired token |
| 403 | The token's role isn't allowed |
| 404 | Not found |
| 409 | Out of stock |
| 422 | Validation failed |

Example session:
```bash
TOKEN=$(curl -s -X POST localhost:8000/api/auth/login -H 'Content-Type: application/json' \
  -d '{"username":"user","password":"user123"}' | php -r 'echo json_decode(stream_get_contents(STDIN))->token;')

curl localhost:8000/api/products?sort=price -H "Authorization: Bearer $TOKEN"
curl -X POST localhost:8000/api/products/1/purchase -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' -d '{"quantity":2}'
```

---

## Deployment (Ubuntu VPS, Nginx + PHP-FPM + MySQL)

```bash
sudo mkdir -p /var/www && cd /var/www
sudo git clone <your-repo-url> vending && cd vending   # or upload the source with scp/rsync
./deploy/deploy.sh                                     # installs packages, creates DB + user, writes .env, configures nginx
sudo nano .env                                         # set APP_URL
sudo certbot --nginx                                   # optional HTTPS
```

Nginx must use `public/` as its document root; `deploy/nginx.conf` already does. On Apache, point the vhost at `public/`. The included `.htaccess` handles the rewrites and passes the `Authorization` header through to PHP.

## Deployment (Wasmer Edge)

`wasmer.toml` (package and run command) and `app.yaml` (app, managed MySQL, env) are already in the repo. Wasmer runs PHP's built-in server with `public/router.php`, the same way `composer serve` does. It injects `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME` and `DB_PASSWORD`, and `config/config.php` reads those names as fallbacks. `DB_SSL=true` turns on the TLS connection the managed MySQL requires.

```bash
curl https://get.wasmer.io -sSfL | sh && wasmer login
composer install --no-dev --optimize-autoloader        # only vendor/, src/, config/, views/, public/ are packaged
wasmer deploy                                          # creates the app and provisions MySQL (region fr-roub1)
wasmer app secrets create JWT_SECRET "$(openssl rand -hex 32)"
wasmer app secrets create APP_URL "https://<your-app>.wasmer.app"
wasmer app database list --with-password               # host, port, user, password
mysql -h <host> -P <port> -u <user> -p --ssl-mode=REQUIRED <db> < database/schema.sql
mysql -h <host> -P <port> -u <user> -p --ssl-mode=REQUIRED <db> < database/seed.sql
wasmer deploy                                          # redeploy so the secrets are picked up
composer install                                       # restore dev dependencies locally
```

To try it locally first, run `wasmer run .` and open http://localhost:8080. It uses the DB settings from your environment.
