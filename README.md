# 🌍 Easy Travel - Tour Booking System

<div align="center">

![Easy Travel Logo](images/logo%20photo%20.png)

**A modern, full-featured tour booking platform built with PHP and MySQL**

[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)
[![Status](https://img.shields.io/badge/Status-Active-success?style=for-the-badge)]()

[Live Demo](#) · [Features](#-features) · [Installation](#-installation) · [Documentation](#-documentation)

</div>

---

## 📋 Table of Contents

- [Overview](#-overview)
- [Features](#-features)
- [System Architecture](#-system-architecture)
- [Database Schema](#-database-schema)
- [Installation](#-installation)
- [Project Structure](#-project-structure)
- [User Roles](#-user-roles)
- [Screenshots](#-screenshots)
- [API Integration](#-api-integration)
- [Contributing](#-contributing)
- [License](#-license)

---

## 🎯 Overview

**Easy Travel** is a comprehensive tour booking system designed to streamline the process of discovering, booking, and managing travel packages. The platform serves three main user types: visitors, customers, and administrators.

### Why Easy Travel?

```
┌─────────────────────────────────────────────────────────────────┐
│                                                                 │
│   🌐 Discover      →    📝 Book      →    ✈️ Travel            │
│                                                                 │
│   Browse amazing        Quick & easy       Enjoy your          │
│   destinations          booking process    adventure!          │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

---

## ✨ Features

### 👥 For Customers

| Feature | Description |
|---------|-------------|
| 🔐 **Secure Authentication** | Register & login with encrypted passwords |
| 🗺️ **Browse Destinations** | Explore tours with detailed information |
| 📅 **Easy Booking** | Book tours with flexible traveler options |
| 💬 **AI Chatbot** | Get instant help with Hugging Face AI integration |
| ⭐ **Reviews & Ratings** | Read and write tour reviews |
| 📱 **Responsive Design** | Works perfectly on all devices |
| 📞 **Phone Confirmation** | Call to confirm bookings |

### 👨‍💼 For Administrators

| Feature | Description |
|---------|-------------|
| 📊 **Dashboard** | Real-time statistics and insights |
| 🏝️ **Tour Management** | Create, edit, and manage tour packages |
| 📋 **Booking Management** | Approve, reject, or manage bookings |
| 👤 **Profile Management** | Update admin profile and password |
| 📈 **Revenue Tracking** | Monitor earnings and performance |

### 🤖 AI-Powered Features

- **Smart Chatbot**: Powered by Meta's LLaMA 3.2 via Hugging Face
- **Contextual Responses**: Travel-specific assistance
- **Session Persistence**: Chat history maintained across pages

---

## 🏗️ System Architecture

```
┌────────────────────────────────────────────────────────────────────────┐
│                           EASY TRAVEL SYSTEM                           │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│    ┌──────────────┐     ┌──────────────┐     ┌──────────────┐         │
│    │   FRONTEND   │     │   BACKEND    │     │   DATABASE   │         │
│    │              │     │              │     │              │         │
│    │  HTML/CSS    │────▶│    PHP       │────▶│   MySQL      │         │
│    │  JavaScript  │◀────│  (MVC)       │◀────│              │         │
│    │              │     │              │     │              │         │
│    └──────────────┘     └──────────────┘     └──────────────┘         │
│           │                    │                                       │
│           │                    │                                       │
│           ▼                    ▼                                       │
│    ┌──────────────┐     ┌──────────────┐                              │
│    │  RESPONSIVE  │     │  HUGGING     │                              │
│    │    UI        │     │  FACE API    │                              │
│    │              │     │  (Chatbot)   │                              │
│    └──────────────┘     └──────────────┘                              │
│                                                                        │
└────────────────────────────────────────────────────────────────────────┘
```

### MVC Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                        MVC PATTERN                          │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│   ┌─────────┐      ┌─────────────┐      ┌─────────┐        │
│   │  VIEW   │◀────▶│ CONTROLLER  │◀────▶│  MODEL  │        │
│   │         │      │             │      │         │        │
│   │ *.php   │      │ *Controller │      │ *Model  │        │
│   │ (HTML)  │      │    .php     │      │  .php   │        │
│   └─────────┘      └─────────────┘      └─────────┘        │
│        │                  │                   │             │
│        │                  │                   │             │
│        ▼                  ▼                   ▼             │
│   ┌─────────┐      ┌─────────────┐      ┌─────────┐        │
│   │ Browser │      │   Routes    │      │ Database│        │
│   │ Display │      │   Logic     │      │  MySQL  │        │
│   └─────────┘      └─────────────┘      └─────────┘        │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

---

## 🗄️ Database Schema

```
┌─────────────────────────────────────────────────────────────────────┐
│                        DATABASE: easy_travel                         │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  ┌─────────────┐         ┌──────────────────┐                      │
│  │   users     │         │  tour_packages   │                      │
│  ├─────────────┤         ├──────────────────┤                      │
│  │ id (PK)     │         │ id (PK)          │                      │
│  │ name        │         │ title            │                      │
│  │ email       │         │ short_description│                      │
│  │ password    │         │ long_description │                      │
│  │ phone       │         │ destination      │                      │
│  │ role        │         │ duration_days    │                      │
│  │ created_at  │         │ price            │                      │
│  └──────┬──────┘         │ image_url_1-5    │                      │
│         │                │ highlights       │                      │
│         │                │ included/excluded│                      │
│         │                │ status           │                      │
│         │                └────────┬─────────┘                      │
│         │                         │                                 │
│         │    ┌────────────────────┼────────────────────┐           │
│         │    │                    │                    │           │
│         ▼    ▼                    ▼                    ▼           │
│  ┌──────────────────┐    ┌──────────────────┐   ┌─────────────┐   │
│  │  tour_bookings   │    │  tour_reviews    │   │   (future)  │   │
│  ├──────────────────┤    ├──────────────────┤   │  payments   │   │
│  │ id (PK)          │    │ id (PK)          │   └─────────────┘   │
│  │ user_id (FK)     │    │ user_id (FK)     │                      │
│  │ tour_package_id  │    │ tour_package_id  │                      │
│  │ booking_reference│    │ rating           │                      │
│  │ travellers_*     │    │ review_title     │                      │
│  │ start_date       │    │ review_text      │                      │
│  │ total_price      │    │ status           │                      │
│  │ status           │    │ created_at       │                      │
│  │ admin_notes      │    └──────────────────┘                      │
│  │ created_at       │                                               │
│  └──────────────────┘                                               │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘
```

### Booking Status Flow

```
┌──────────────────┐     ┌──────────────┐     ┌──────────────┐
│    PENDING_      │────▶│  CONFIRMED   │────▶│  COMPLETED   │
│  CONFIRMATION    │     │              │     │              │
└────────┬─────────┘     └──────────────┘     └──────────────┘
         │
         │ (if rejected)
         ▼
┌──────────────────┐
│    REJECTED      │
└──────────────────┘

         │ (if cancelled by user)
         ▼
┌──────────────────┐
│    CANCELLED     │
└──────────────────┘
```

---

## 🚀 Installation

### Prerequisites

- PHP 8.0 or higher
- MySQL 8.0 or higher
- XAMPP / WAMP / MAMP (or any Apache server)
- Web browser (Chrome, Firefox, Safari, Edge)

### Step-by-Step Installation

```bash
# 1. Clone the repository
git clone https://github.com/nahid0-0/Easy-Travel.git

# 2. Move to your web server directory
# For XAMPP (macOS):
mv Easy-Travel /Applications/XAMPP/xamppfiles/htdocs/

# For XAMPP (Windows):
# Move to C:\xampp\htdocs\

# For WAMP (Windows):
# Move to C:\wamp64\www\

# 3. Start Apache and MySQL in XAMPP/WAMP

# 4. Create database
# Open phpMyAdmin: http://localhost/phpmyadmin
# Create database named: easy_travel

# 5. Import database schema
# Import: create_tour_packages_table.sql
# Import: sample-tours.sql (optional - for demo data)
```

### Database Setup

```sql
-- Create the database
CREATE DATABASE easy_travel;
USE easy_travel;

-- Run the SQL files in order:
-- 1. create_tour_packages_table.sql (creates all tables)
-- 2. sample-tours.sql (optional demo data)
-- 3. update_bookings_table.sql (if upgrading)
```

### Configuration

No `.env` file required! Database credentials are configured in the PHP files:

```php
$host = 'localhost';
$dbname = 'easy_travel';
$username = 'root';
$password = '';
```

---

## 📁 Project Structure

```
Easy-Travel/
│
├── 📄 index.html              # Landing page
├── 📄 login.html              # User login
├── 📄 signup.html             # User registration
├── 📄 style.css               # Main stylesheet
│
├── 📁 admin/                  # Admin panel (MVC)
│   ├── 📄 home.php            # Admin dashboard
│   ├── 📄 manage-tours.php    # Tour management
│   ├── 📄 manage-bookings.php # Booking management
│   ├── 📄 profile.php         # Admin profile
│   ├── 📁 controllers/        # Business logic
│   │   ├── AdminController.php
│   │   └── BookingController.php
│   ├── 📁 models/             # Data access
│   │   ├── AdminModel.php
│   │   └── BookingModel.php
│   └── 📁 views/              # View templates
│
├── 📁 customer/               # Customer panel (MVC)
│   ├── 📄 home.php            # Customer dashboard
│   ├── 📄 destinations.php    # Browse tours
│   ├── 📄 tour-details.php    # Tour details
│   ├── 📄 book-tour.php       # Booking page
│   ├── 📄 my-bookings.php     # User bookings
│   ├── 📄 chatbot-widget.php  # AI chatbot
│   ├── 📄 chatbot-api.php     # Chatbot API proxy
│   ├── 📁 controllers/        # Business logic
│   │   ├── BookingController.php
│   │   ├── CustomerController.php
│   │   └── DestinationController.php
│   ├── 📁 models/             # Data access
│   │   ├── BookingModel.php
│   │   ├── CustomerModel.php
│   │   └── DestinationModel.php
│   └── 📁 views/              # View templates
│       └── partials/
│
├── 📁 images/                 # Static images
├── 📁 uploads/                # User uploads
│   └── 📁 tours/              # Tour images
│
└── 📄 *.sql                   # Database scripts
```

---

## 👤 User Roles

### Role Hierarchy

```
┌─────────────────────────────────────────────────────────┐
│                    USER ROLES                           │
├─────────────────────────────────────────────────────────┤
│                                                         │
│   ┌─────────────┐                                       │
│   │   ADMIN     │  Full system access                   │
│   │             │  • Manage tours                       │
│   │             │  • Approve/reject bookings            │
│   │             │  • View all data                      │
│   └──────┬──────┘                                       │
│          │                                              │
│          ▼                                              │
│   ┌─────────────┐                                       │
│   │  CUSTOMER   │  Limited access                       │
│   │             │  • Browse tours                       │
│   │             │  • Make bookings                      │
│   │             │  • Write reviews                      │
│   │             │  • Use chatbot                        │
│   └──────┬──────┘                                       │
│          │                                              │
│          ▼                                              │
│   ┌─────────────┐                                       │
│   │   VISITOR   │  Public access                        │
│   │             │  • View landing page                  │
│   │             │  • Register/Login                     │
│   └─────────────┘                                       │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

### Access Matrix

| Feature | Visitor | Customer | Admin |
|---------|:-------:|:--------:|:-----:|
| View landing page | ✅ | ✅ | ✅ |
| Browse tours | ❌ | ✅ | ✅ |
| Book tours | ❌ | ✅ | ❌ |
| Write reviews | ❌ | ✅ | ❌ |
| Use chatbot | ❌ | ✅ | ❌ |
| Manage tours | ❌ | ❌ | ✅ |
| Approve bookings | ❌ | ❌ | ✅ |
| View analytics | ❌ | ❌ | ✅ |

---

## 📸 Screenshots

### Landing Page
```
┌─────────────────────────────────────────────────────────┐
│  🌍 Easy Travel                    Login | Sign Up     │
├─────────────────────────────────────────────────────────┤
│                                                         │
│         Travel, enjoy and live a new                    │
│              and full life                              │
│                                                         │
│    [Find out more]                      🧳 👩           │
│                                                         │
├─────────────────────────────────────────────────────────┤
│                                                         │
│    📍 Popular Destinations                              │
│    ┌─────┐  ┌─────┐  ┌─────┐                           │
│    │Rome │  │London│  │Paris│                           │
│    └─────┘  └─────┘  └─────┘                           │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

### Admin Dashboard
```
┌─────────────────────────────────────────────────────────┐
│  🌍 Easy Travel ADMIN    Dashboard | Tours | Bookings  │
├─────────────────────────────────────────────────────────┤
│                                                         │
│  👋 Welcome back, Admin!                               │
│                                                         │
│  ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐  │
│  │ 👥 150   │ │ 🗺️ 25    │ │ 📋 340   │ │ ৳50,000  │  │
│  │Customers │ │ Tours    │ │ Bookings │ │ Revenue  │  │
│  └──────────┘ └──────────┘ └──────────┘ └──────────┘  │
│                                                         │
│  Recent Bookings                                        │
│  ┌─────────────────────────────────────────────────┐   │
│  │ #ET2411  │ Cox's Bazar  │ Pending  │ [Approve]  │   │
│  │ #ET2410  │ Sundarbans   │ Confirmed│ [View]     │   │
│  └─────────────────────────────────────────────────┘   │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

---

## 🤖 API Integration

### Hugging Face Chatbot

The chatbot uses Meta's LLaMA 3.2 model via Hugging Face's inference API.

```
┌─────────────────────────────────────────────────────────┐
│                  CHATBOT ARCHITECTURE                   │
├─────────────────────────────────────────────────────────┤
│                                                         │
│   ┌──────────┐    ┌──────────────┐    ┌────────────┐  │
│   │  User    │───▶│ chatbot-     │───▶│ Hugging    │  │
│   │  Input   │    │ widget.php   │    │ Face API   │  │
│   └──────────┘    └──────────────┘    └────────────┘  │
│                          │                    │        │
│                          │                    │        │
│                          ▼                    ▼        │
│                   ┌──────────────┐    ┌────────────┐  │
│                   │ chatbot-     │◀───│ LLaMA 3.2  │  │
│                   │ api.php      │    │ Model      │  │
│                   │ (PHP Proxy)  │    │            │  │
│                   └──────────────┘    └────────────┘  │
│                          │                             │
│                          ▼                             │
│                   ┌──────────────┐                     │
│                   │ sessionStorage│                    │
│                   │ (Chat History)│                    │
│                   └──────────────┘                     │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

**Configuration:**
```php
// customer/chatbot-api.php
$model = "meta-llama/Llama-3.2-3B-Instruct";
$api_url = "https://router.huggingface.co/hf-inference/v1/chat/completions";
```

---

## 🔧 Configuration Options

### Database Configuration
Edit in PHP files:
```php
$host = 'localhost';      // Database host
$dbname = 'easy_travel';  // Database name
$username = 'root';       // Database user
$password = '';           // Database password
```

### Chatbot Configuration
Edit in `customer/chatbot-api.php`:
```php
$api_key = 'your_huggingface_api_key';
$model = 'meta-llama/Llama-3.2-3B-Instruct';
```

---

## 🛠️ Tech Stack

| Layer | Technology |
|-------|------------|
| **Frontend** | HTML5, CSS3, JavaScript |
| **Backend** | PHP 8.0+ |
| **Database** | MySQL 8.0+ |
| **Architecture** | MVC Pattern |
| **AI/ML** | Hugging Face API (LLaMA 3.2) |
| **Icons** | Font Awesome 6 |
| **Fonts** | Google Fonts (Poppins) |

---

## 📞 Booking Flow

```
┌─────────────────────────────────────────────────────────────────┐
│                      BOOKING PROCESS                            │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  1️⃣ BROWSE          2️⃣ SELECT           3️⃣ BOOK               │
│  ┌─────────┐       ┌─────────┐        ┌─────────┐             │
│  │Browse   │──────▶│View Tour│───────▶│Fill     │             │
│  │Tours    │       │Details  │        │Form     │             │
│  └─────────┘       └─────────┘        └─────────┘             │
│                                            │                   │
│                                            ▼                   │
│  4️⃣ CONFIRM         5️⃣ APPROVAL         6️⃣ DONE              │
│  ┌─────────┐       ┌─────────┐        ┌─────────┐             │
│  │Call     │──────▶│Admin    │───────▶│Booking  │             │
│  │📞       │       │Approves │        │Confirmed│             │
│  │01312142199      └─────────┘        └─────────┘             │
│  └─────────┘                                                   │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

---

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

---

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

---

## 👨‍💻 Author

**Nahid**
- GitHub: [@nahid0-0](https://github.com/nahid0-0)

---

## 🙏 Acknowledgments

- [Hugging Face](https://huggingface.co/) for AI/ML API
- [Font Awesome](https://fontawesome.com/) for icons
- [Google Fonts](https://fonts.google.com/) for Poppins font
- [XAMPP](https://www.apachefriends.org/) for local development

---

<div align="center">

**⭐ Star this repository if you found it helpful!**

Made with ❤️ in Bangladesh 🇧🇩

</div>
