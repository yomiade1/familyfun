<?php

// Backups (Milestone 13): the steward screen and the server commands.
return [
    'nav' => 'Backups',
    'title' => 'Backups',
    'about' => 'About backups',
    'about_help' => 'A backup is one file holding everything the family has made here: people, homes, quizzes, articles, game items, scores, notes, settings and uploaded pictures. The sermon text is left out; install it again from Sermon library after restoring.',
    'nightly' => 'A backup is made every night at :time (UTC) and kept on the server for :days days. One is also made before every update.',
    'last' => 'Last backup: :when (:size).',
    'none' => 'No backup has been made yet.',
    'make' => 'Make a backup and download it',
    'made' => 'Backup made',
    'upload' => 'Add a backup from this computer',
    'upload_help' => 'A backup file downloaded from a Family Fun site. It is checked and kept with the others; nothing is replaced until someone restores it from the server.',
    'uploaded' => 'Backup added',
    'file' => 'Backup file',
    'kept' => 'Kept backups',
    'kept_help' => 'Newest first. Download one to keep a copy somewhere safe, away from the server.',
    'download' => 'Download',
    'reasons' => [
        'manual' => 'Made by a steward',
        'nightly' => 'Nightly',
        'before-update' => 'Before an update',
        'before-restore' => 'Before a restore',
        'uploaded' => 'Added from a computer',
    ],
    'restore' => 'Restoring a backup',
    'restore_help' => 'Restoring replaces everything on this site with what the backup holds. It is done by the person who runs the server, with one command (docs/INSTALL.md, "Restoring a backup"):',
    'restore_command' => 'php artisan familyfun:restore :file',
    'restore_example' => 'familyfun-YYYYMMDD-HHMMSS-manual.zip',
    'restore_after' => 'The current data is backed up first. Restart the site afterwards.',

    'errors' => [
        'unreadable' => 'This file cannot be read as a backup.',
        'not_backup' => 'This file is not a Family Fun backup.',
        'newer' => 'This backup was made by a newer Family Fun (:version). Update this site first, then restore it.',
    ],

    'console' => [
        'made' => 'Backup made: :path (:size)',
        'pruned' => '{0} No old backups to remove.|{1} Removed 1 backup older than seven days.|[2,*] Removed :count backups older than seven days.',
        'missing' => 'No backup found at :name.',
        'about' => 'This backup was made by Family Fun :version at :when.',
        'confirm' => 'Replace everything on this site with this backup?',
        'safety' => 'The current data was backed up first: :path',
        'restored' => 'Restored.',
        'sermon_text' => 'The sermon text was installed when the backup was made. Install it again from Sermon library on the steward screens.',
        'restart' => 'Restart the site now so every part of it starts afresh (Coolify: Restart; Docker: docker compose restart).',
        'fresh' => 'A new install: nothing to back up.',
        'newer' => 'This database was made by a newer release of Family Fun than this one (:version): it has run :migrations. Starting would risk the family\'s data, so this release will not start. Go back to the newer release, or restore a backup made by this one.',
        'before_update' => 'Backed up before :count new migrations: :path',
    ],
];
