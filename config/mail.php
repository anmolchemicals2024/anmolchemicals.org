<?php
/**
 * Mail settings for the career application email  (save as: <website>/config/mail.php)
 * Prints nothing. Keep the password only here.
 */

if (!defined('MAIL_HOST'))        define('MAIL_HOST', 'smtp.gmail.com');
if (!defined('MAIL_PORT'))        define('MAIL_PORT', 465);
if (!defined('MAIL_SECURE'))      define('MAIL_SECURE', 'ssl');            // 465 = 'ssl', 587 = 'tls'
if (!defined('MAIL_USER'))        define('MAIL_USER', 'ask.mubychem@gmail.com');
if (!defined('MAIL_PASS'))        define('MAIL_PASS', 'yjyv zatg zelv qfzl');                 // <- mailbox password
if (!defined('MAIL_FROM'))        define('MAIL_FROM', 'ask.mubychem@gmail.com');   // a mailbox on your domain
if (!defined('MAIL_FROM_NAME'))   define('MAIL_FROM_NAME', 'Anmol Chemicals Careers');

// Used only when career_page.email in the admin is empty or invalid
if (!defined('MAIL_HR_FALLBACK')) define('MAIL_HR_FALLBACK', ' hr@anmolchemicals.org');

// Local XAMPP only, when the mail server certificate is rejected. KEEP false ON THE LIVE SERVER.
if (!defined('MAIL_ALLOW_SELF_SIGNED')) define('MAIL_ALLOW_SELF_SIGNED', true);