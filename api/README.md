# Inventory Management System

## Project Description

The Inventory Management System is a web-based application developed to manage products, categories, suppliers, and stock transactions. It uses a relational database to store and organize inventory information.

The system allows users to add, view, update, and delete inventory records, record stock IN and stock OUT transactions, and monitor available stock.

## Technologies Used

- PHP
- MySQL
- MySQLi
- HTML
- CSS
- XAMPP
- phpMyAdmin
- Visual Studio Code
- Postman

## Main Features

- Dashboard displaying inventory summaries.
- Product management (Create, Read, Update, Delete).
- Category management.
- Supplier management.
- Stock IN and Stock OUT transactions.
- Stock transaction history.
- Low-stock monitoring.
- JSON API endpoints for inventory operations.
- Validation to prevent stock from going below available inventory.

## Database Design

The project uses a MySQL database named `inventory_db`.

The database contains five tables:

| Table | Description |
|---|---|
| `products` | Stores product information and stock quantities. |
| `categories` | Stores product categories. |
| `suppliers` | Stores supplier information. |
| `stock_transactions` | Records stock IN and OUT transactions. |
| `users` | Stores user account information. |

### Database Relationships

- One category can be associated with multiple products.
- One supplier can be associated with multiple products.
- One product can have multiple stock transactions.

## Project Structure

```text
INVENTORY_DB/
│
├── api/
│   ├── products.php
│   ├── categories.php
│   ├── suppliers.php
│   └── stock_transactions.php
│
├── database.php
├── index.php
├── products.php
├── edit_product.php
├── categories.php
├── suppliers.php
├── stock_transactions.php
└── README.md
```

## Installation and Setup

### Requirements

- XAMPP
- PHP
- MySQL
- Web browser
- Postman (for API testing)

### Steps

1. Install XAMPP on your computer.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Place the `INVENTORY_DB` project folder inside the XAMPP `htdocs` directory.
4. Open phpMyAdmin at:

   `http://localhost/phpmyadmin`

5. Create a MySQL database named:

   `inventory_db`

6. Create or import the five database tables with their required columns and foreign-key relationships.
7. Open `database.php` and verify the database connection settings.
8. Open the application in your browser:

   `http://localhost/INVENTORY_DB/`

## API Endpoints

The project provides the following JSON API endpoints:

### Products API

`http://localhost/INVENTORY_DB/api/products.php`

- GET – Retrieve products.
- POST – Add a product.
- PUT – Update a product.
- DELETE – Delete a product when database relationships allow it.

### Categories API

`http://localhost/INVENTORY_DB/api/categories.php`

- GET – Retrieve categories.
- POST – Add a category.
- PUT – Update a category.
- DELETE – Delete a category when database relationships allow it.

### Suppliers API

`http://localhost/INVENTORY_DB/api/suppliers.php`

- GET – Retrieve suppliers.
- POST – Add a supplier.
- PUT – Update a supplier.
- DELETE – Delete a supplier when database relationships allow it.

### Stock Transactions API

`http://localhost/INVENTORY_DB/api/stock_transactions.php`

- GET – Retrieve stock transaction history.
- POST – Record stock IN or stock OUT transactions.

Stock transactions are preserved as inventory history rather than being updated or deleted through this API.

## API Testing

Postman was used to test the JSON API endpoints.

For JSON requests:

1. Select the appropriate HTTP method.
2. Enter the API endpoint URL.
3. Select Body.
4. Select raw.
5. Choose JSON.
6. Enter the JSON request data.
7. Click Send.

The APIs were tested for successful operations and input validation, including insufficient-stock protection.

## Testing Results

The following features were tested:

- Database connection.
- Dashboard display.
- Product CRUD operations.
- Category CRUD operations.
- Supplier CRUD operations.
- Stock IN transactions.
- Stock OUT transactions.
- Stock availability validation.
- API GET, POST, PUT, and DELETE operations where supported.

## Future Improvements

- Implement user login and authentication.
- Add user roles and permissions.
- Add inventory reports and export features.
- Improve search and filtering.
- Add automated testing.

