Starlink2 is a comprehensive B2B (Business-to-Business) marketplace platform connecting 
food businesses (cafes, restaurants, food stalls) directly with suppliers, wholesalers, and home bakers.

System Requirements
Server Environment: XAMPP (Apache & MySQL) or any standard LAMP/WAMP stack.
PHP Version: PHP 8.0 or higher recommended.
Internet Connection: Required for external APIs (ToyyibPay, ip-api.com Geolocation, CDNs for Tailwind CSS & FontAwesome).

Setup Instructions
Move Files: Place the entire starlink2 folder inside your XAMPP htdocs directory (e.g., C:\xampp\htdocs\starlink2).

Database Setup:
Open XAMPP Control Panel and start Apache and MySQL.
Go to http://localhost/phpmyadmin in your browser.
Create a new database named starlink_db.
Import the provided .sql database backup file into starlink_db.

Run the Application:
Open your browser and navigate to http://localhost/starlink2/.
Test Login Credentials
To easily evaluate and test the different features of the platform, you can use the 
following pre-configured test accounts (or register your own!).
 
1. Admin Account (Platform Management)
Use this account to approve vendors, manage payout requests, and view overall platform statistics.
Email: 
admin@starlink.com
Password: password123

2. Vendor Account (Supplier / Wholesaler)
Use this account to manage products, view incoming orders,
update business profile, and purchase premium advertisements.
Email: 
aromafoodsupply202@gmail.com
Password: password123

4. Buyer Account (Cafe / Restaurant Owner)
Use this account to browse the marketplace, add items to the cart,
checkout using different payment methods, and live-track orders.
Email: 
serribakery178@gmail.com
Password: password123

Key Technical Features & Integrations
Payment Gateway: ToyyibPay Staging API for seamless FPX and Card transactions.
Smart Geolocation: Uses ip-api.com during checkout to detect cross-state deliveries and prevent logistical errors.
Live Order Tracking: Implements AJAX polling to create a "Grab-style" real-time visual progress tracker for buyers.
Dynamic Routing: Automatically detects whether it is running on a local XAMPP environment or a live production server (InfinityFree) and adjusts database connections accordingly.
