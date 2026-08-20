# PropertyFinder (PHP)

**A real-estate listing platform in plain PHP and MySQL: browse and post properties, save favourites,
report listings, request owner verification, and moderate all of it from an admin area.**

<p>
  <img alt="PHP" src="https://img.shields.io/badge/PHP-777BB4?style=flat-square&logo=php&logoColor=white">
  <img alt="MySQL" src="https://img.shields.io/badge/MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white">
</p>

> This is the original version of the project. It was later rebuilt on the MERN stack, with the same
> feature set and behaviour, in
> **[PropertyFinder-MERN](https://github.com/aliomar139/PropertyFinder-MERN)**.

## Features

| | |
|---|---|
| **Accounts** | Sign up, log in, password reset by emailed code, and password change. Sessions guard every page. |
| **Listings** | Create, edit, and delete properties with photo uploads and per-image clearing. |
| **Browsing** | Listing page with filters, a details page, and per-user favourites. |
| **Reporting** | Users can flag a listing; each user may report a given property once. |
| **Owner verification** | Users submit documents; an admin approves or rejects the request. |
| **Admin area** | User management, ban and unban owners, property moderation, reports, and verification queues. |

## Tech

PHP (procedural, `mysqli`) · MySQL · HTML · CSS · JavaScript · [PHPMailer](https://github.com/PHPMailer/PHPMailer)
for the password-reset and notification email.

## Running it locally

The app is written for a classic LAMP/XAMPP setup: a PHP-enabled web server with a MySQL database
alongside it.

1. Copy the repository into your web root (`htdocs/` on XAMPP) and start Apache and MySQL.
2. Create a MySQL database named `project`.
3. Create the tables the pages query: `account`, `property`, `property_details`, `property_images`,
   `favorites`, `report`, and `verification_requests`. No schema dump is committed, so the columns
   have to be read off the queries in the PHP files (or taken from the Mongoose models in the MERN
   rewrite, which mirror them one for one).
4. Point the connection variables at your database. Each page opens its own connection near the top:

   ```php
   $servername = "localhost";
   $username   = "root";
   $password   = "";
   $dbname     = "project";
   ```

5. Open `welcome.php` in the browser.

Configure the SMTP credentials in the PHPMailer calls before using the password-reset flow.

## Layout

```
.
├── welcome.php, login.php, signUp.php, reset.php     entry and authentication
├── home.php, listPage.php, property_details.php      browsing
├── property_management.php, editproperty-details.php listing management
├── favorites.php, reports.php, verify_req.php        user actions
├── admin.php, user_management.php, ban_user.php, …   moderation
├── PHPMailer/                                        vendored mail library
├── css/                                              stylesheets
└── pictures/                                         static and sample images
```

## Notes

This was a university-era project and it shows its age in places: credentials live inline in each
page rather than in configuration, queries are built with string concatenation, and there is no
schema migration. Those are precisely the things the MERN rewrite fixes, and they are documented in
that repository's migration notes.
