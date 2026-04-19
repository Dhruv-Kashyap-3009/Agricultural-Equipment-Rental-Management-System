# Agricultural Equipment Rental System

A web-based platform developed using **PHP** and **MySQL** that allows farmers and equipment owners to manage the renting of agricultural machinery in an efficient and user-friendly way. The system helps users browse available equipment, view details, book machinery, and manage rental activities online.

## Features

- User registration and login
- Separate roles for **users** and **equipment owners**
- Add, update, and manage equipment listings
- Browse available agricultural equipment
- Book equipment for rent
- Manage rental details and user records
- Responsive and simple user interface
- Secure database connectivity using PHP and MySQL

## Technologies Used

- **Frontend:** HTML, CSS, Bootstrap
- **Backend:** PHP
- **Database:** MySQL
- **Server Environment:** XAMPP

## Project Objective

The main objective of this project is to provide a digital solution for renting agricultural equipment. Many farmers cannot afford to buy costly machinery, so this platform helps them rent the required equipment easily, while owners can list their machinery and generate income.

## System Modules

### 1. User Module
- Register and log in
- Browse equipment
- View equipment details
- Rent/book equipment

### 2. Owner Module
- Register and log in
- Add equipment details
- Update or remove listed equipment
- Manage booking requests

### 3. Admin/Management Module
- Monitor users and owners
- Manage database records
- Oversee platform activities

## Database

The system uses MySQL to store:
- User details
- Owner details
- Equipment information
- Booking/rental records

## Installation and Setup

### Prerequisites
Make sure you have the following installed:
- [XAMPP](https://www.apachefriends.org/)
- PHP
- MySQL
- Web browser

### Steps to Run the Project

1. **Download or copy the project folder**
   - Place the project folder inside:
     ```bash
     C:\xampp\htdocs\
     ```

2. **Start XAMPP**
   - Open XAMPP Control Panel
   - Start **Apache**
   - Start **MySQL**

3. **Create the database**
   - Open browser and go to:
     ```bash
     http://localhost/phpmyadmin
     ```
   - Create a new database, for example:
     ```sql
     AGRI_RENT
     ```

4. **Import the SQL file**
   - Select the created database
   - Click **Import**
   - Choose the `.sql` file provided in the project
   - Click **Go**

5. **Configure database connection**
   - Open the database connection file (for example `db.php` or `config.php`)
   - Update database credentials if needed:
     ```php
     $host = "localhost";
     $username = "root";
     $password = "";
     $database = "AGRI_RENT";
     ```

6. **Run the project**
   - Open browser and visit:
     ```bash
     http://localhost/AgriRent/
     ```

## Folder Structure

```bash
AgriRent/
│── admin/
│── css/
│── js/
│── images/
│── includes/
│── db.php
│── index.php
│── login.php
│── register.php
│── equipment.php
│── booking.php
│── header.php
│── footer.php
│── database.sql
