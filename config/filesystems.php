<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),
    'disks' => [
        'identity_documents' => [
            'driver' => 'local',
            'root' => storage_path('app/private/identity-documents'),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
        ],
        'dispute_evidence' => [
            'driver' => 'local',
            'root' => storage_path('app/private/dispute-evidence'),
            'visibility' => 'private',
            'serve' => false,
            'throw' => true,
        ],
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],
        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],
        'property_photos' => [
            'driver' => 'local',
            'root' => public_path('uploads/properties'),
            'url' => env('APP_URL').'/uploads/properties',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],
    ],
    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],
];
