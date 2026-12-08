<?php
// Database settings (XAMPP defaults). Change these if your MySQL setup is different.
const DB_HOST = '127.0.0.1';
const DB_NAME = 'taka_safi';
const DB_USER = 'root';
const DB_PASS = '';

const APP_NAME = 'Taka Safi Nakuru';
date_default_timezone_set('Africa/Nairobi');

// Works from htdocs/taka-safi (XAMPP) or any sub-folder automatically.
$__doc  = rtrim(str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$__root = str_replace('\\', '/', __DIR__);
define('BASE_PATH', ($__doc !== '' && str_starts_with($__root, $__doc)) ? substr($__root, strlen($__doc)) : '');

// ---- Alerts to residents (SMS for phone numbers, email for email addresses)
// 'log'  = write each message to storage/notifications.log (safe for demos and testing)
// 'live' = really send: SMS through Africa's Talking, email through PHP mail()
const NOTIFY_MODE = 'log';
const NOTIFY_FROM = 'no-reply@takasafi.local';   // sender address for emails

// Africa's Talking SMS (needed only when NOTIFY_MODE is 'live')
const AT_USERNAME = 'sandbox';     // your Africa's Talking username
const AT_API_KEY  = '';            // your Africa's Talking API key
const AT_SENDER   = '';            // optional approved sender ID, leave empty to use the default
const AT_SANDBOX  = true;          // set false when using your live account
