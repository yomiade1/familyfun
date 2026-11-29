<?php

return [
    'nav' => 'Sermon library',
    'title' => 'Sermon library',
    'catalogue' => 'Catalogue',
    'catalogue_help' => ':count sermons, with their codes, titles, dates and places. Always there; it holds no sermon text.',
    'text' => 'Full sermon text',
    'text_help' => 'Optional, about 100 MB. With it, the Studio can show a paragraph, search the sermons and attach exact quotes. Everything else works without it, including the starter Message quizzes, which carry their own quotes.',
    'state' => [
        'none' => 'Not installed.',
        'installing' => 'Installing… This can take a few minutes. Refresh the page to see when it is done.',
        'installed' => 'Installed: :sermons sermons, :paragraphs paragraphs (:when, :source).',
        'failed' => 'The last install did not finish: :error',
    ],
    'source' => ['upload' => 'from an uploaded archive', 'download' => 'downloaded'],
    'download' => 'Download the text',
    'download_help' => 'The server downloads the sermon library once, at the exact version Family Fun uses (:commit), from github.com.',
    'upload' => 'Install from an archive',
    'upload_help' => 'The library as a .zip or .tar.gz file, for example the “Download ZIP” of the sermon library on GitHub.',
    'archive' => 'Library archive',
    'remove' => 'Remove the text',
    'remove_help' => 'Takes the full text off this install. Quotes already attached to questions stay as they are.',
    'started' => 'The sermon text is being installed. It is ready when this page says so.',
    'removed' => 'The sermon text has been removed.',
    'errors' => [
        'download' => 'The download did not work (status :status).',
        'empty' => 'No sermon files were found in that archive.',
        'archive' => 'That file is not a .zip or .tar.gz archive.',
    ],
];
