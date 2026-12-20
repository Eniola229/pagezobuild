<?php

/*
| Every admin permission. Group => [key => label].
| Roles are edited in Admin > Roles. Super Admin always has everything.
*/
return [
    'Customers' => [
        'customers.view' => 'View customers',
        'customers.suspend' => 'Suspend and reactivate customers',
        'customers.impersonate' => 'Sign in as a customer',
        'customers.edit_plan' => 'Change a customer plan',
        'customers.delete' => 'Delete customers',
    ],
    'Websites' => [
        'websites.view' => 'View websites',
        'websites.suspend' => 'Suspend websites',
        'websites.delete' => 'Delete websites',
    ],
    'Payments and subscriptions' => [
        'payments.view' => 'View payments',
        'payments.refund' => 'Refund payments',
        'subscriptions.manage' => 'Manage subscriptions',
        'plans.view' => 'View plans',
        'plans.edit' => 'Edit plans and prices',
        'coupons.manage' => 'Manage coupons',
    ],
    'Features' => [
        'features.manage' => 'Manage the Feature Manager',
    ],
    'Templates and legal' => [
        'templates.view' => 'View templates',
        'templates.create' => 'Create templates',
        'templates.edit' => 'Edit templates',
        'templates.publish' => 'Publish templates',
        'legal.view' => 'View legal documents',
        'legal.edit' => 'Edit legal documents',
        'legal.publish' => 'Publish legal documents',
        'templates.manage' => 'Create, edit and delete site templates',
    ],
    'Support' => [
        'support.view' => 'View support chats',
        'support.reply' => 'Reply to support chats',
        'support.assign' => 'Assign support chats',
        'support.close' => 'Close support chats',
        'support.reviews.view' => 'View support ratings',
    ],
    'Tracking' => [
        'tracking.manage' => 'Manage tracking and ad platforms',
    ],
    'Newsletters, blog and careers' => [
        'newsletters.view' => 'View newsletters',
        'newsletters.send' => 'Send newsletters',
        'blog.manage' => 'Manage the blog',
        'careers.manage' => 'Manage careers',
    ],
    'AI' => [
        'ai.manage' => 'Manage AI settings',
        'ai.view_logs' => 'View AI logs',
    ],
    'Branding' => [
        'branding.manage' => 'Manage logo, favicon and marketing media',
    ],
    'Admin team' => [
        'admins.view' => 'View admins',
        'admins.invite' => 'Invite admins',
        'admins.suspend' => 'Suspend admins',
        'roles.manage' => 'Manage roles and permissions',
    ],
    'Settings and logs' => [
        'settings.view' => 'View settings',
        'settings.edit' => 'Edit settings',
        'system.view' => 'View system health and updates',
        'system.manage' => 'Apply updates, clear caches, reset the cron address',
        'webhooks.view' => 'View webhook log',
        'webhooks.retry' => 'Retry webhooks',
        'audit.view' => 'View audit log',
        'reports.view' => 'View reports',
        'reports.export' => 'Export reports',
    ],
];
