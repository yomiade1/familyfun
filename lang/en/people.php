<?php

// The steward screens for people and invitation links.
return [
    'nav' => 'People',
    'singular' => 'person',
    'plural' => 'people',
    'new' => 'Add a person',
    'section' => 'Who they are',
    'section_help' => 'Adults and stewards sign in with a personal link and then a PIN. Children tap their picture on a device where the grown-up who looks after them is signed in.',
    'name' => 'Name',
    'avatar' => 'Picture',
    'role' => 'Role',
    'roles' => [
        'steward' => 'Steward',
        'adult' => 'Adult',
        'child' => 'Child',
    ],
    'role_help' => 'Stewards can do everything, including these screens. Adults play, host and look after their children. Children play.',
    'guardian' => 'Looked after by',
    'guardian_help' => 'The adult who signs in for them and can change their profile.',
    'home' => 'Home',
    'no_home' => 'No home',
    'birth_year' => 'Year of birth (optional)',
    'birth_year_help' => 'For children: used later to show games for their age.',
    'active' => 'Active',
    'active_help' => 'Someone who is not active cannot sign in, and is signed out at once.',
    'sign_in' => 'Signing in',
    'status' => [
        'taps' => 'Taps their picture',
        'pin' => 'Has a PIN',
        'invited' => 'Invited, link open until :date',
        'needs_link' => 'Needs a personal link',
        'locked' => 'Locked until :time after wrong PINs',
        'inactive' => 'Not active',
    ],
    'filters' => [
        'active' => 'Active only',
    ],
    'deactivate' => 'Deactivate',
    'deactivate_heading' => 'Deactivate :name?',
    'deactivate_body' => ':name will be signed out and cannot sign in until reactivated. Nothing they made is removed.',
    'deactivated' => ':name is no longer active.',
    'reactivate' => 'Reactivate',
    'reactivated' => ':name is active again.',
    'you' => 'you',

    'invite' => 'Personal link',
    'invite_heading' => 'Make a personal link for :name?',
    'invite_body' => 'The link works once and lasts :days days. Opening it lets :name choose a picture and a new PIN, so it also resets a forgotten PIN. Any earlier link for :name stops working.',
    'invite_confirm' => 'Make the link',

    'link' => [
        'title' => 'Personal link for :name',
        'intro' => 'Send this link to :name yourself, for example by WhatsApp. It works once, on the device where they open it, until :date.',
        'label' => 'Personal link',
        'copy' => 'Copy the link',
        'copied' => 'Copied.',
        'whatsapp' => 'Share by WhatsApp',
        'whatsapp_help' => 'Opens WhatsApp with the link ready to send. Nothing is sent until you choose who to send it to.',
        'once' => 'This page shows the link only now. If it is lost, make a new one: the old one then stops working.',
        'gone' => 'The link is shown only once, right after it is made. Make a new link if you need it again.',
        'make' => 'Make a new link',
        'back' => 'Back to people',
    ],

    'console' => [
        'none' => 'There is no active steward. Finish first-run setup at /setup.',
        'number' => 'Number',
        'choose' => 'Run the command again with the number of the steward who needs a link.',
        'link' => 'Personal link for :name. It works once and lasts :days days:',
    ],

    'errors' => [
        'own_role' => 'You cannot change your own role or deactivate yourself here.',
    ],
];
