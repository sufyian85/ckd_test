<?php
/**
 * Copy this file to config.php and fill in your local database credentials.
 * config.php is git-ignored so real credentials never get committed.
 */

return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'ckd_patient_diary_app',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'  => 'CKD Patient Diary',
        // Generate your own random string for production.
        'session_name' => 'ckd_diary_session',
    ],
];
