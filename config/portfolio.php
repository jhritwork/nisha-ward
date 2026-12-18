<?php

return [
    'privacy_version' => env('PRIVACY_NOTICE_VERSION', 'draft-1'),
    'privacy_approved' => (bool) env('PRIVACY_APPROVED', false),
    'privacy_contact' => env('PRIVACY_CONTACT'),
    'retention_days' => env('CITIZEN_RETENTION_DAYS'),
    'deletion_responsible' => env('PRIVACY_DELETION_RESPONSIBLE'),
    'backup_retention_days' => env('BACKUP_RETENTION_DAYS'),
    'notification_email' => env('WARD_NOTIFICATION_EMAIL'),
];
