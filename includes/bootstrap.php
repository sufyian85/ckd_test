<?php
/** Single entry point every page includes first. */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0'); // flip to '1' locally while developing if needed

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

auth_start_session();

$APP_NAME = ckd_config()['app']['name'] ?? 'CKD Patient Diary';
