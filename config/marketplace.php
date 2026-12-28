<?php

return [
    'name' => 'MicroIncomeBD',

    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // minor units: BDT 100, USD 2, EUR 2
    'min_withdrawal' => ['BDT' => 10000, 'USD' => 200, 'EUR' => 200],

    // Marketplace roles only get "marketplace" permissions; staff roles only get "admin" ones.
    'permissions' => [
        'marketplace' => ['jobs.claim', 'submissions.create', 'withdrawals.request', 'jobs.create',
            'submissions.review', 'deposits.create', 'tickets.create'],
        'admin' => ['users.view', 'users.manage', 'roles.manage', 'categories.manage', 'commission.manage',
            'jobs.moderate', 'disputes.resolve', 'deposits.approve', 'withdrawals.approve', 'reports.finance',
            'tickets.manage', 'settings.manage', 'gateways.manage', 'currencies.manage', 'countries.manage',
            'referrals.manage', 'logs.view'],
    ],

    'roles' => [
        'worker' => ['jobs.claim', 'submissions.create', 'withdrawals.request', 'tickets.create'],
        'client' => ['jobs.create', 'submissions.review', 'deposits.create', 'tickets.create'],
        'super-admin' => '*',
        'finance-admin' => ['deposits.approve', 'withdrawals.approve', 'reports.finance'],
        'moderator' => ['jobs.moderate', 'disputes.resolve', 'categories.manage'],
        'support-agent' => ['tickets.manage', 'users.view'],
    ],
];
