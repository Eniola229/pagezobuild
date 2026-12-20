<?php

/* Default roles. The Super Admin can change all of these in Admin > Roles. */
return [
    'super-admin' => [
        'name' => 'Super Admin',
        'description' => 'Everything. This role is protected.',
        'protected' => true,
        'permissions' => ['*'],
    ],
    'finance' => [
        'name' => 'Finance',
        'description' => 'Payments, refunds, subscriptions, plans, coupons and reports.',
        'protected' => false,
        'permissions' => [
            'customers.view', 'websites.view', 'payments.view', 'payments.refund', 'subscriptions.manage',
            'plans.view', 'plans.edit', 'coupons.manage', 'reports.view', 'reports.export', 'webhooks.view',
        ],
    ],
    'support' => [
        'name' => 'Support',
        'description' => 'Support inbox, customers, websites and help articles.',
        'protected' => false,
        'permissions' => [
            'customers.view', 'customers.suspend', 'websites.view', 'websites.suspend',
            'support.view', 'support.reply', 'support.assign', 'support.close', 'support.reviews.view',
        ],
    ],
    'marketing' => [
        'name' => 'Marketing',
        'description' => 'Newsletters, blog, tracking, coupons and branding.',
        'protected' => false,
        'permissions' => [
            'newsletters.view', 'newsletters.send', 'blog.manage', 'tracking.manage', 'coupons.manage',
            'templates.view', 'reports.view', 'branding.manage',
        ],
    ],
    'content' => [
        'name' => 'Content / Templates',
        'description' => 'Templates, legal documents, help articles, blog posts and careers.',
        'protected' => false,
        'permissions' => [
            'templates.view', 'templates.create', 'templates.edit', 'templates.publish',
            'legal.view', 'legal.edit', 'legal.publish', 'blog.manage', 'careers.manage',
        ],
    ],
];
