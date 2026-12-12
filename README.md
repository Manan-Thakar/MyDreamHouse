# 🏡 MyDreamHouse – Real Estate Management System

A web-based Real Estate Management System developed using PHP and MySQL to simplify property management and connect customers, builders, agencies, and administrators through a centralized platform.

## 📌 About the Project

MyDreamHouse is a real estate management platform designed to manage properties, builders, customers, agencies, and property inquiries.

The system provides role-based access and allows users to explore properties, manage property information, upload documents, and communicate through property inquiries.

## ✨ Key Features

- **Role-Based Authentication:** Separate access for Admin, Customer, Builder, and Agency.
- **Property Management:** Add, update, view, and manage property listings.
- **Property Search:** Search properties by name, address, or property type.
- **Property Details:** View property information, images, and related details.
- **Customer Inquiries:** Customers can submit inquiries about properties.
- **Builder Dashboard:** Builders can manage their properties and upload property photos and documents.
- **Agency Management:** Agencies can manage related inquiries and contact customers.
- **Document Management:** Upload and manage property-related legal documents.
- **Property Comparison:** Compare available properties.
- **Responsive Interface:** User-friendly web interface.

## 🛠️ Technologies Used

**Frontend**
- HTML5
- CSS3
- JavaScript
- Bootstrap

**Backend**
- PHP

**Database**
- MySQL

**Development Tools**
- Visual Studio Code
- XAMPP
- Git and GitHub

## 👥 User Roles

| Role | Main Responsibilities |
|---|---|
| Admin | Manage customers, builders, agencies, properties, and inquiries |
| Customer | Explore properties and submit inquiries |
| Builder | Manage properties, photos, and documents |
| Agency | Manage related property inquiries and contact customers |

## 📂 Project Structure

```text
MyDreamHouse/
│
├── admin/
├── assets/
│   ├── css/
│   ├── images/
│   └── js/
│
├── config/
├── database/
├── includes/
├── manage/
├── setup/
├── uploads/
│
├── index.php
├── login.php
├── register.php
├── properties.php
├── property.php
├── dashboard.php
└── README.md
```

## ⚙️ Installation and Setup

### Requirements
- PHP 8.1 or later
- MySQL or MariaDB
- Apache Server
- XAMPP or another compatible local server

### Steps

1. Download or clone this repository.
2. Place the `mydreamhouse` project folder inside the XAMPP `htdocs` directory.
3. Start Apache and MySQL from XAMPP Control Panel.
4. Open phpMyAdmin.
5. Import `database/schema.sql` to create the database.
6. Select the database and import `database/migration_property_video_agency_contact.sql` once.
7. Configure your database credentials and base URL in `config/config.php`.
8. Open the following URL in your browser:

```text
http://localhost/mydreamhouse/
```

9. Open the admin setup page once to create the first Admin account:

```text
http://localhost/mydreamhouse/setup/create_admin.php
```

10. Remove or disable the setup directory after creating the Admin account.

**Note:** Refer to `DATABASE_NOTES.md` and the project documentation for additional setup details.

## 🎯 Project Objective

The main objective of MyDreamHouse is to provide a centralized platform for managing real estate activities, improving property information management, and simplifying communication between customers, builders, agencies, and administrators.

## 👨‍💻 Developer

**Manan Thakar**

Computer Engineering Student

GitHub: https://github.com/Manan-Thakar

---

⭐ If you find this project interesting, consider giving the repository a star!
