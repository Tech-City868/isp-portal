<?php

$name = ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'rules' => 'required|string|max:120'];
$phone = ['key' => 'phone', 'label' => 'Phone', 'type' => 'text', 'rules' => 'nullable|string|max:20'];

return [
    'department' => [
        'label' => 'Department', 'table' => 'departments', 'fields' => [$name],
        'unique' => 'name', 'used' => [['employees', 'department_id'], ['positions', 'department_id']],
    ],
    'position' => [
        'label' => 'Position', 'table' => 'positions',
        'fields' => [$name, ['key' => 'department_id', 'label' => 'Department', 'type' => 'select', 'from' => 'departments', 'rules' => 'nullable|exists:departments,id']],
        'unique' => 'name', 'used' => [['employees', 'position_id']],
    ],
    'payhead' => [
        'label' => 'Payhead', 'table' => 'payheads',
        'fields' => [
            $name,
            ['key' => 'type', 'label' => 'Type', 'type' => 'select', 'options' => ['earning' => 'Earning (+)', 'deduction' => 'Deduction (-)'], 'rules' => 'required|in:earning,deduction'],
            ['key' => 'calc', 'label' => 'Calculation', 'type' => 'select', 'options' => ['fixed' => 'Fixed amount (৳)', 'percent' => '% of basic'], 'rules' => 'required|in:fixed,percent'],
            ['key' => 'value', 'label' => 'Default value', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:10000000'],
        ],
        'unique' => 'name', 'used' => [['employee_payheads', 'payhead_id']],
    ],
    'resign-rule' => [
        'label' => 'Resign rule', 'table' => 'resign_rules',
        'fields' => [
            ['key' => 'name', 'label' => 'Rule name', 'type' => 'text', 'rules' => 'required|string|max:120'],
            ['key' => 'notice_days', 'label' => 'Notice (din)', 'type' => 'number', 'rules' => 'required|integer|min:0|max:365'],
            ['key' => 'note', 'label' => 'Note', 'type' => 'text', 'rules' => 'nullable|string|max:255'],
        ],
        'unique' => 'name', 'used' => [['resignations', 'rule_id']],
    ],

    'bw-category' => [
        'label' => 'Item category', 'group' => 'Bandwidth buy', 'table' => 'bw_categories', 'fields' => [$name],
        'unique' => 'name', 'used' => [['bw_items', 'category_id']],
    ],
    'bw-item' => [
        'label' => 'Item', 'group' => 'Bandwidth buy', 'table' => 'bw_items',
        'fields' => [
            $name,
            ['key' => 'category_id', 'label' => 'Category', 'type' => 'select', 'from' => 'bw_categories', 'rules' => 'nullable|exists:bw_categories,id'],
            ['key' => 'rate', 'label' => 'Rate (per Mbps)', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:10000000'],
        ],
        'unique' => 'name', 'used' => [['bandwidth_bills', 'item_id']],
    ],
    'bw-provider' => [
        'label' => 'Provider', 'group' => 'Bandwidth buy', 'table' => 'bw_providers', 'fields' => [$name, $phone],
        'unique' => 'name', 'used' => [['bandwidth_bills', 'provider_id']],
    ],
    'bw-client' => [
        'label' => 'Bandwidth client', 'group' => 'Bandwidth sale', 'table' => 'bw_clients',
        'fields' => [
            $name, $phone,
            ['key' => 'mbps', 'label' => 'Capacity (Mbps)', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:10000000'],
            ['key' => 'rate', 'label' => 'Rate (per Mbps)', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:10000000'],
        ],
        'unique' => 'name', 'used' => [['bandwidth_sales', 'client_id']],
    ],
    'supplier' => [
        'label' => 'Supplier', 'group' => 'Purchase', 'table' => 'suppliers', 'fields' => [$name, $phone],
        'unique' => 'name', 'used' => [['purchases', 'supplier_id']],
    ],
    'inv-category' => [
        'label' => 'Item category', 'group' => 'Inventory', 'table' => 'inv_categories', 'fields' => [$name],
        'unique' => 'name', 'used' => [['inv_items', 'category_id']],
    ],
    'inv-item' => [
        'label' => 'Item', 'group' => 'Inventory', 'table' => 'inv_items',
        'fields' => [
            $name,
            ['key' => 'category_id', 'label' => 'Category', 'type' => 'select', 'from' => 'inv_categories', 'rules' => 'nullable|exists:inv_categories,id'],
            ['key' => 'unit', 'label' => 'Unit', 'type' => 'text', 'rules' => 'required|string|max:20'],
            ['key' => 'sale_price', 'label' => 'Sale price', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:10000000'],
        ],
        'unique' => 'name', 'used' => [['purchase_lines', 'item_id'], ['inv_sales', 'item_id'], ['inv_issues', 'item_id']],
    ],
    'leave-type' => [
        'label' => 'Leave type', 'group' => 'Leave management', 'table' => 'leave_types',
        'fields' => [
            $name,
            ['key' => 'days_per_year', 'label' => 'Days / year', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:365'],
            ['key' => 'is_paid', 'label' => 'Paid?', 'type' => 'select', 'options' => ['1' => 'Paid', '0' => 'Unpaid'], 'rules' => 'required|in:0,1'],
        ],
        'unique' => 'name', 'used' => [['leave_applications', 'leave_type_id']],
    ],
];
