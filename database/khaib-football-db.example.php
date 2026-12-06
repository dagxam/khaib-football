<?php
// Copy to khaib-football-db.php ONE directory ABOVE the site document root.
// Fill in credentials using the hosting panel over HTTPS. Never commit real credentials.
// Tables with the kf_ prefix are created automatically after the first successful connection.
// Alternatively configure KF_DB_HOST, KF_DB_PORT, KF_DB_NAME, KF_DB_USER, KF_DB_PASSWORD in the server environment.
return [
 'host' => 'localhost', // replace with the host shown in hosting panel
 'port' => 3306,
 'database' => 'footbal',
 'user' => 'REPLACE_WITH_DATABASE_USER',
 'password' => 'REPLACE_WITH_NEW_PASSWORD'
];
