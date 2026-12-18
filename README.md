 <p align="right"><strong>English</strong> | <a href="README.ru.md">Русский</a></p>

# TradeCore

**TradeCore** is a B2B trade, inventory, and order management application built with Laravel and Vue.js.

The project focuses on practical business workflows: product catalog management, warehouse inventory operations, and sales order processing. It is designed as a full-stack application with a versioned REST API and a separate Vue.js SPA.

## Project status

- **Backend:** Core business modules and REST API are implemented.
- **Frontend:** SPA foundation, authentication flow, routing, localization, and shared form utilities are implemented. Business module interfaces are still in progress.
- **Infrastructure:** Local Docker Compose development environment is configured.
- **Testing:** Backend feature and unit tests are available.

## Business modules

### 1. Product Catalog

- Product categories.
- Products and product details.
- Units of measurement.
- Product prices and currencies.
- Search, filtering, and sorting.

### 2. Warehouse & Inventory

- Multiple warehouses.
- Warehouse stock balances.
- Stock receipts and write-offs.
- Transfers between warehouses.
- Stock movement history.

### 3. Sales & Orders

- Customer management.
- Sales order creation and order items.
- Product availability checks.
- Order status management.
- Order shipment and cancellation.

### Main business workflow

1. Products and categories are managed in the catalog.
2. Goods are received into a warehouse.
3. The system updates stock balances.
4. A manager creates a customer order.
5. The system validates product availability and processes the order.
6. Warehouse staff ship the order.
7. Stock balances and order status are updated accordingly.

## Technology stack

### Backend

- PHP 8.5
- Laravel 13
- Laravel Sanctum
- REST API (`/api/v1`)
- Eloquent ORM
- PostgreSQL 19
- Redis 8
- PHPUnit

### Frontend

- Vue 3
- TypeScript
- Vue Router
- Pinia
- Axios
- Vue I18n
- Vite 8
- Tailwind CSS 4

### Infrastructure

- Docker and Docker Compose
- Nginx
- PHP-FPM
- Node.js 26
- Composer
- npm
- PostgreSQL
- Redis
- Mailpit

## Engineering practices

The project emphasizes business correctness, data integrity, and maintainable application structure.

Implemented and applied practices include:

- Laravel Form Requests for request validation.
- API Resources for response formatting.
- Service classes for business operations.
- Database transactions for critical workflows.
- Row-level locking when concurrent stock operations require it.
- Database constraints to protect inventory data integrity.
- Decimal arithmetic for product quantities and monetary calculations.
- Automated tests for business rules and API behavior.
- Role-based access control for administrative operations.

The application follows Laravel conventions. Additional abstractions are introduced where they improve separation of responsibilities, testability, and maintainability.

## API overview

All application API endpoints are versioned under `/api/v1`.

| Area | Endpoints |
|---|---|
| Health check | `GET /api/v1/health` |
| Authentication | `POST /api/v1/login`, `POST /api/v1/logout`, `GET /api/v1/user` |
| Categories | `/api/v1/categories` |
| Products | `/api/v1/products` |
| Warehouses | `/api/v1/warehouses` |
| Customers | `/api/v1/customers` |
| Units | `GET /api/v1/units` |
| Currencies | `GET /api/v1/currencies` |
| Stock balances | `GET /api/v1/stocks`, `GET /api/v1/products/{product}/stock-balance` |
| Stock movements | `/api/v1/stock-movements` |
| Orders | `/api/v1/orders` |
| User management | `/api/v1/users` |

Stock movement operations:

- `POST /api/v1/stock-movements/receipts`
- `POST /api/v1/stock-movements/write-offs`
- `POST /api/v1/stock-movements/transfers`

Order operations:

- `POST /api/v1/orders`
- `POST /api/v1/orders/{order}/ship`
- `POST /api/v1/orders/{order}/cancel`

Most API endpoints require authentication through Laravel Sanctum. User management operations are restricted to administrators.

## Project scope

TradeCore is intentionally limited to three interconnected business modules. It is not intended to be a full ERP or CRM system.

The current scope does not include accounting, payment processing, supplier procurement workflows, billing, multi-tenancy, a mobile application, or AI features.

Real-time notifications, advanced queue monitoring, and API documentation may be considered as later improvements where they provide value to the core workflows.

## Requirements

- Git
- Docker Desktop with Docker Compose v2
- WSL2 with Ubuntu (for Windows development)
- GNU Make

PHP, Composer, Node.js, npm, PostgreSQL, and Redis run inside Docker containers and do not need to be installed directly in WSL.

## Installation

Run the following commands from the repository root in WSL/Ubuntu.

### 1. Clone the repository

```bash
git clone https://github.com/rak-vladimir/trade-core.git
cd trade-core
```

### 2. Configure environment variables

```bash
cp .env.example .env
```

Review the local environment settings in `.env`, especially the database credentials. The application container connects to PostgreSQL using the Docker service name `database`.

Do not commit `.env` or any real credentials.

### 3. Validate and build the Docker environment

```bash
make config
make build
```

### 4. Start the containers

```bash
make up
make ps
```

The development environment includes the PHP application, Nginx, Node.js/Vite, PostgreSQL, Redis, and Mailpit.

### 5. Install dependencies

Install PHP dependencies:

```bash
make composer-install
```

Install JavaScript dependencies:

```bash
make npm-ci
```

### 6. Generate the application key

```bash
make key
```

### 7. Run database migrations and seeders

```bash
make migrate
make seed
```

### 8. Open the application

Open:

- Application: [http://localhost](http://localhost)
- Mailpit: [http://localhost:8025](http://localhost:8025)

The Vite development server is started by Docker Compose and is available at `http://localhost:5173`.

## Demo accounts

The database seeders create local demonstration accounts:

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@trade-core.local` | `password` |
| Manager | `manager@trade-core.local` | `password` |

These credentials are intended for local development only. Change or remove them before deploying the application to any shared or production environment.

## Useful commands

| Command | Description |
|---|---|
| `make help` | Show available Makefile commands |
| `make config` | Validate Docker Compose configuration |
| `make build` | Build Docker images |
| `make up` | Build and start containers |
| `make down` | Stop containers |
| `make restart` | Restart containers |
| `make ps` | Show container status |
| `make logs` | Follow container logs |
| `make shell` | Open a shell in the application container |
| `make artisan ARGS="list"` | Run an Artisan command |
| `make composer ARGS="validate"` | Run a Composer command |
| `make composer-install` | Install PHP dependencies |
| `make npm ARGS="run build"` | Run an npm command |
| `make npm-ci` | Install dependencies from `package-lock.json` |
| `make migrate` | Run database migrations |
| `make seed` | Run database seeders |
| `make fresh` | Drop all tables and rerun migrations |
| `make test` | Run Laravel tests |

Frontend commands can also be executed through the Node.js container:

```bash
make npm ARGS="run typecheck"
make npm ARGS="run lint"
make npm ARGS="run format:check"
make npm ARGS="run test"
make npm ARGS="run build"
```

## Repository structure

```text
trade-core/
├── _docker/             # Docker, Nginx, and PHP configuration
├── app/                 # Laravel application
├── bootstrap/            # Laravel bootstrap
├── config/               # Application configuration
├── database/             # Migrations, factories, and seeders
├── lang/                 # Backend translations
├── public/               # Public entry point and built assets
├── resources/
│   ├── css/              # Application styles
│   ├── js/               # Vue SPA and TypeScript source
│   └── views/            # Blade views
├── routes/               # API and web routes
├── tests/                # Automated tests
├── .env.example
├── Makefile
├── composer.json
├── package.json
└── README.md
```

## Development roadmap

The project is being developed incrementally:

1. Laravel application foundation and Docker environment.
2. Vue 3, TypeScript, and SPA foundation.
3. Authentication and access control.
4. Product Catalog module.
5. Warehouse & Inventory module.
6. Sales & Orders module.
7. Additional automated tests and quality improvements.
8. Further infrastructure and documentation improvements where needed.

---

TradeCore is a portfolio project demonstrating full-stack development, Laravel application architecture, REST API design, and the implementation of interconnected business workflows.
