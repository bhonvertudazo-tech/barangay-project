<?php
require_once __DIR__ . '/_bootstrap.php';

json_response([
    'ok' => true,
    'name' => 'BMIS API',
    'endpoints' => [
        'POST /BMIS/barangay-system/api/resident_login.php',
        'GET /BMIS/barangay-system/api/me.php',
        'GET /BMIS/barangay-system/api/requests.php',
        'POST /BMIS/barangay-system/api/requests_create.php',
        'GET /BMIS/barangay-system/api/mediation.php',
        'POST /BMIS/barangay-system/api/mediation_create.php',
        'GET /BMIS/barangay-system/api/notifications.php',
        'POST /BMIS/barangay-system/api/notifications_read.php',
        'GET /BMIS/barangay-system/api/verify_document.php?code=...',
    ],
]);
