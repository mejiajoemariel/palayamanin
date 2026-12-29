<?php
// Copy this file to config.php (same folder) and fill in your Hostinger database details.
// hPanel > Databases > MySQL Databases shows the database name, user and host.
return [
    'db_host'     => 'localhost',
    'db_name'     => 'u123456789_palay',
    'db_user'     => 'u123456789_palay',
    'db_pass'     => 'change-me',
    'app_name'    => 'Palay Farm Diary',
    'timezone'    => 'Asia/Manila',
    // Folder for receipt uploads. It must NOT be inside public_html.
    'upload_dir'  => __DIR__ . '/../storage/uploads',
    'max_upload_mb' => 5,
    'max_storage_mb' => 300,              // photos and receipts per account; the admin has no limit
    'base_url' => '',                     // e.g. https://palayamanin.example.com, used in password emails
    // Optional daily task reminder email for the admin's crops (needs a cron job, see the setup guide).
    'reminder_email' => '',               // where to send, e.g. your Gmail
    'mail_from'      => '',               // an address on your own domain, e.g. farm@yourdomain.com; also sends password emails
];
