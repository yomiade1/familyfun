<?php

// Self-hosting (Milestone 13): the release this code is, and backups.
return [

    // The release, from the VERSION file at the repository's root (the
    // Docker image is tagged with the same number).
    'version' => trim((string) @file_get_contents(base_path('VERSION'))) ?: 'dev',

    // Backups: one archive holding the database and the uploads. Kept on the
    // data volume (storage/app is the volume in the Docker image).
    'backups' => [
        'path' => env('FAMILYFUN_BACKUPS', storage_path('app/backups')),
        // How many days of backups to keep. The newest is always kept.
        'keep_days' => 7,
        // The time of the nightly backup, in UTC.
        'nightly_at' => env('FAMILYFUN_BACKUP_AT', '02:30'),
        // Tables left out: what the app makes again by itself (caches,
        // sessions, queued jobs) and the sermon text, which is about 160 MB
        // and installed again from the Sermon library screen.
        'skip_tables' => [
            'migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs',
            'sermon_paragraphs',
        ],
        // Folders of storage/app/private that are only passing through.
        'skip_private' => ['sermon-uploads', 'livewire-tmp', 'backup-uploads'],
    ],

    // Demo mode (Milestone 13): the sample family from the prototype.
    'demo' => [
        'data' => database_path('data/demo-family.php'),
    ],
];
