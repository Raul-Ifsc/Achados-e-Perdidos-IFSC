<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),

    // Disco onde ficam as fotos dos itens: "public" (pasta local) ou "supabase" (Supabase Storage).
    // Em hospedagem com disco temporário (Vercel), use "supabase".
    'fotos_disk' => env('FOTOS_DISK', 'public'),

    'disks' => [
        'supabase' => [
            'driver' => 's3',
            'key' => env('SUPABASE_S3_KEY'),
            'secret' => env('SUPABASE_S3_SECRET'),
            'region' => env('SUPABASE_S3_REGION', 'us-east-1'),
            'bucket' => env('SUPABASE_S3_BUCKET', 'fotos'),
            'endpoint' => env('SUPABASE_S3_ENDPOINT'),
            'use_path_style_endpoint' => true,
            'throw' => false,
        ],


        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],
    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],
];
