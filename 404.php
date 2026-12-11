<?php
http_response_code(404);
require_once __DIR__ . '/includes/database-functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found | Anmol Chemicals</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #fff;
            color: #333;
        }

        .error-container {
            min-height: 100vh;
            display: flex;
            align-items: center;          /* vertical center */
            justify-content: flex-start;  /* push content to the left */
            padding: 20px 6%;
            box-sizing: border-box;
            background-image: url(<?= BASE_URL ?>/images/404.png);
             /* background-image: url('/web.anmolchemicals.org/images/404.png'); */
            background-size: cover;
            background-position: center right;
            background-repeat: no-repeat;
        }

        .error-content {
            width: 56%;                   /* stay inside the white area */
            min-width: 300px;
            text-align: center;           /* text centered within the left block */
        }

        h1 {
            font-size: 120px;
            color: #284a8a;
            margin: 0;
            line-height: 1;
        }

        h2 {
            font-size: 42px;
            color: #1a2040;
            margin: 10px 0 20px;
        }

        p {
            color: #666;
            font-size: 17px;
            line-height: 1.5;
            margin: 0;
        }

        a {
            display: inline-block;
            margin-top: 30px;
            padding: 14px 50px;
            background: #284a8a;
            color: #fff;
            text-decoration: none;
            border-radius: 50px;          /* pill button */
            font-weight: bold;
            text-transform: uppercase;
            transition: background 0.3s;
        }

        a:hover {
            background: #0d3b7a;
        }

        /* Tablet / mobile: center content over the image */
       @media (max-width: 900px) {
            .error-container {
                justify-content: center;
                padding: 20px;
                background-image: none;   /* removes the image */
                background-color: #fff;
            }
            .error-content {
                width: 100%;
            }
            h1 { font-size: 80px; }
            h2 { font-size: 28px; }
        }

         @media (max-width: 1024px) {
            .error-container {
                justify-content: center;
                padding: 20px;
                background-image: none;   /* removes the image */
                background-color: #fff;
            }
            .error-content {
                width: 100%;
            }
            h1 { font-size: 110px; }
            h2 { font-size: 38px; }
        }
    </style>
</head>
<body>

<div class="error-container">
    <div class="error-content">
        <h1>404</h1>
        <h2>Page Not Found</h2>

        <p>We're sorry, the page you requested could not be found.<br>
           Please go back to the homepage.</p>

        <a href="/anmolchemicals.org/index.php">Go Home</a>
    </div>
</div>

</body>
</html>