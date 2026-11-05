DMF Secure Viewer - MySQL Version

Default Login:
Username: admin
Password: admin123

Setup:
1. Upload all files to your subdomain folder, e.g. public_html/dmf.mubychem.org/
2. Create/import database tables using schema.sql in phpMyAdmin.
3. Edit config.php:
   DB_NAME, DB_USER, DB_PASS, BASE_URL
4. Create uploads folder if missing and set permission 755/775.
5. Open https://dmf.mubychem.org/ and login.

Important:
- Browser-level restrictions are added: right click, text selection, Ctrl+P, Ctrl+S, Ctrl+C, print CSS, no PDF toolbar.
- PDF is rendered on canvas using PDF.js CDN, so viewer page needs internet access for CDN files.
- No website can 100% stop screenshots or advanced developer-tool access.

Database note:
If your old table uses password instead of password_hash, either import schema.sql fresh or rename column to password_hash.
