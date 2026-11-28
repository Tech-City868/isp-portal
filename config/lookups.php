<?php

return [
    'zone' => ['label' => 'Zone', 'column' => 'zone_id', 'parent' => null],
    'sub_zone' => ['label' => 'Sub zone', 'column' => 'sub_zone_id', 'parent' => 'zone'],
    'box' => ['label' => 'Box', 'column' => 'box_id', 'parent' => 'sub_zone'],
    'connection_type' => ['label' => 'Connection type', 'column' => 'connection_type_id', 'parent' => null],
    'client_type' => ['label' => 'Client type', 'column' => 'client_type_id', 'parent' => null],
    'protocol_type' => ['label' => 'Protocol type', 'column' => 'protocol_type_id', 'parent' => null],
    'profile' => ['label' => 'Profile', 'column' => 'profile_id', 'parent' => null],
    'billing_status' => ['label' => 'Billing status', 'column' => 'billing_status_id', 'parent' => null],
    'district' => ['label' => 'District', 'column' => 'district_id', 'parent' => null],
    'upazila' => ['label' => 'Upazila', 'column' => 'upazila_id', 'parent' => 'district'],
];
