# FreshCart - Hyperlocal E-commerce Web Application

FreshCart is a full-stack, single-vendor, hyperlocal e-commerce web application built from scratch. It is designed for a single store selling products like fruits, vegetables, and other food items directly to individual customers and restaurant businesses.

This project was built with a strict constraint: **no third-party APIs, libraries, or frameworks**. All functionality, including the database schema, backend logic, frontend UI, and even data visualizations, is custom-coded using procedural PHP, MySQL, and vanilla HTML/CSS/JavaScript.

## Core Features

The application is divided into four distinct, role-based dashboards:

### 1. Admin Dashboard (`/admin`)
The central control panel for managing the entire store.
- **Secure Login:** Unique login for the administrator.
- **Product Management:** Full CRUD (Create, Read, Update, Delete) for products and categories, including image uploads.
- **Order Management:** View all incoming orders, update their status (Pending, Processing, Out for Delivery, Delivered, Cancelled), and manually assign orders to delivery personnel.
- **User Management:** View and manage all registered customers, restaurants, and delivery boys.
- **Advanced Reporting:**
    - Sales reports (daily, weekly, monthly trends).
    - Product reports (top-selling, low-stock items).
    - Customer reports (top customers by order volume).
    - Product rating reports.
    - All reports feature simple, custom-built data visualizations (bar charts, line graphs) created with the HTML5 Canvas API.
- **Advanced Sorting:** All primary data tables (Orders, Products) can be sorted by various columns.

### 2. Customer Dashboard (`/user`)
The primary e-commerce portal for individual customers.
- **Authentication:** Secure user registration and login.
- **Profile Management:** Users can update their profile, delivery address, and password. Address input includes manual latitude and longitude fields.
- **Shopping Experience:** Browse products by category, use a search bar, and view product details.
- **Persistent Shopping Cart:** A session-based cart that remembers items.
- **Checkout:** A multi-step checkout process with "Cash on Delivery" as the payment method.
- **Order History:** View complete order history and track the real-time status of current orders.
- **Product Ratings:** After an order is delivered, users can rate the products they purchased.

### 3. Restaurant Dashboard (`/restaurant`)
A B2B portal tailored for business clients.
- **Separate Authentication:** Unique registration and login for restaurants.
- **Bulk Order Interface:** A specialized table-based UI optimized for placing large, recurring orders for multiple items at once.
- **Order History & Invoicing:** View past orders and download/print simplified invoices for their records.

### 4. Delivery Boy Dashboard (`/delivery`)
A streamlined, task-focused interface for delivery personnel.
- **Secure Login:** Each delivery boy has their own credentials.
- **Task Management:** View a list of currently assigned orders with customer name, address (including lat/long), and order details.
- **Real-time Status Updates:** Update the order status (e.g., "Out for Delivery", "Delivered") with the click of a button, which immediately reflects across the entire system.
- **Performance Reporting:** View a history of completed deliveries and a summary of total orders and value delivered.

## Technology Stack

- **Backend:** **Procedural PHP** (No frameworks like Laravel or Symfony).
- **Database:** **MySQL**.
- **Frontend:** **Vanilla HTML, CSS, and JavaScript** (No libraries like Bootstrap or jQuery).
- **Security:**
    - **SQL Injection:** All database queries use **Prepared Statements** (MySQLi).
    - **Password Hashing:** Passwords are securely hashed using `password_hash()` and verified with `password_verify()`.
    - **Cross-Site Scripting (XSS):** All user inputs are sanitized with `htmlspecialchars()` before being displayed.
- **Geolocation:** Location-based distance calculations are performed manually using the **Haversine formula** implemented in a dedicated PHP function.

## Installation and Setup

To run FreshCart on a local server (like XAMPP, MAMP, or WAMP):

**1. Database Setup:**
   - Open your MySQL database management tool (e.g., phpMyAdmin).
   - Create a new database named `freshcart`.
   - Select the `freshcart` database and go to the "Import" tab.
   - Upload and import the `schema.sql` file provided in this project. This will create all the necessary tables and insert a default admin user.

**2. File Placement:**
   - Clone or download the project files.
   - Place the entire project folder into your web server's root directory (`htdocs` for XAMPP, `www` for WAMP/MAMP).

**3. Database Connection:**
   - Open the file `/includes/db_connect.php`.
   - Verify that the database credentials match your local environment. The default is set for a standard XAMPP installation:
     ```php
     define('DB_SERVER', 'localhost');
     define('DB_USERNAME', 'root');
     define('DB_PASSWORD', ''); // Default is empty
     define('DB_NAME', 'freshcart');
     ```
   - If your MySQL username or password are different, update them in this file.

**4. Web Server Configuration:**
   - Ensure your Apache server has `mod_rewrite` enabled if you plan to implement SEO-friendly URLs in the future (not required for the current version).
   - Make sure the `/assets/uploads/products/` directory is writable by the web server so that product images can be uploaded.

**5. Accessing the Application:**
   - Start your Apache and MySQL services.
   - Open your web browser and navigate to `http://localhost/FreshCart/` (or the name you gave the project folder).
   - You will see the main portal page with links to the different dashboards.

**Default Admin Credentials:**
- **Username:** `admin`
- **Password:** `admin_password`

It is highly recommended to change the admin password immediately after your first login via the database.
