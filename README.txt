AlbumRanker - Music Album Review Platform

A web platform where music enthusiasts can review albums, leave comments, and interact with other users.

Demo:
Live demo available at: https://albumrankerkafasoft.great-site.net/

Authors:
- Atabek Kaiypov 
- Fatih Arslan

Features:
- Album management (add, edit, delete)
- Rating and review system
- User profiles with follow functionality
- Album favoriting
- Detailed album information
- Album cover upload
- Review likes
- Extensive music genre categories

Installation:
1. Install XAMPP (includes PHP 8.x and MySQL 8.x)
2. Place project files in C:\xampp\htdocs\albumRanker
3. Start Apache and MySQL from XAMPP Control Panel
4. Create database album_ranker and import database.sql
5. Configure database settings in config.php
6. Access via http://localhost/albumRanker

Technical Stack:
- PHP 8.x
- MySQL 8.x
- CSS
- JavaScript

Project Structure:
- assets/ - Images and media files
- css/ - Style files
- includes/ - PHP files
- js/ - JavaScript files
- uploads/ - Album covers
- img/ - Site images

Database:
Main tables: albums, users, reviews, ratings, followers, favorites, genres, tracks

Security:
- Password hashing
- XSS/SQL injection protection
- Session management
- Secure file upload

About:
This project was developed as a term project for SENG216 - Web Programming course at Ted University. All rights reserved by the authors. 