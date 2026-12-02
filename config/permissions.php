<?php

return [
    'modules' => [
        'dashboard' => [
            'label' => 'Dashboard',
            'routes' => ['dashboard'],
        ],
        'config' => [
            'label' => 'Configuration & Packages',
            'routes' => ['lookups.*', 'packages.*'],
        ],
        'clients' => [
            'label' => 'Client Management',
            'routes' => [
                'client-requests.*',
                'customers.*',
                'left-clients.*',
                'schedules.*',
                'change-requests.*',
                'bulk.*',
                'export.clients',
                'print.clients',
                'clients.sync',
            ],
        ],
        'billing' => [
            'label' => 'Billing & Payments',
            'routes' => [
                'invoices.*',
                'payments.*',
                'export.invoices',
                'print.invoices',
                'print.invoice-docs',
            ],
        ],
        'network' => [
            'label' => 'Online & Usage',
            'routes' => ['online.*', 'usage.*'],
        ],
        'resellers' => [
            'label' => 'MAC Reseller',
            'routes' => [
                'resellers.*',
                'reseller-tariffs.*',
                'reseller-charges.*',
                'reseller-funding.*',
                'reseller-clients.*',
                'reseller-notices.*',
                'fund-requests.*',
                'fund-invoices.*',
                'pgw.*',
            ],
        ],
        'support' => [
            'label' => 'Support & Ticketing',
            'routes' => ['tickets.*', 'ticket-categories.*'],
        ],
        'bandwidth' => [
            'label' => 'Bandwidth Buy & Sale',
            'routes' => ['bandwidth.*'],
        ],
        'purchase_inventory' => [
            'label' => 'Purchase & Inventory',
            'routes' => ['purchases.*', 'inventory.*'],
        ],
        'accounts' => [
            'label' => 'Income, Expense & Accounting',
            'routes' => ['accounts.*'],
        ],
        'hr_payroll' => [
            'label' => 'HR & Payroll',
            'routes' => ['hr.*'],
        ],
        'leave' => [
            'label' => 'Leave Management',
            'routes' => ['leave.*'],
        ],
        'tasks' => [
            'label' => 'Task Management',
            'routes' => ['tasks.*'],
        ],
        'mikrotik' => [
            'label' => 'MikroTik Server & Import',
            'routes' => ['mikrotik.*', 'import.*'],
        ],
        'gateways' => [
            'label' => 'Payment Gateways',
            'routes' => ['gateways.*'],
        ],
        'reports' => [
            'label' => 'Reports',
            'routes' => ['reports.*'],
        ],
        'messaging' => [
            'label' => 'SMS / Messaging',
            'routes' => ['sms.*'],
        ],
        'setup_masters' => [
            'label' => 'Setup Masters',
            'routes' => ['setup.masters.*'],
        ],
        'staff' => [
            'label' => 'Staff Users & Permissions',
            'routes' => ['staff.*'],
        ],
    ],
];
