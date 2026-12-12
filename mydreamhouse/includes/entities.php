<?php
// People attributes follow the Relational Model and database/mydreamhouse.sql.
return [
    'customers' => [
        'title' => 'Customers', 'role' => 'customer', 'table' => 'customer', 'pk' => 'c_id',
        'list' => ['c_id' => 'ID', 'c_name' => 'Name', 'c_email' => 'Email', 'c_contact_no' => 'Contact', 'c_address' => 'Address'],
        'search' => ['c_name', 'c_email', 'c_contact_no', 'c_address'],
        'fields' => [
            'c_name' => ['label' => 'Name', 'required' => true, 'max' => 30],
            'c_address' => ['label' => 'Address', 'max' => 255, 'full' => true],
            'c_contact_no' => ['label' => 'Contact number', 'max' => 10],
            'c_email' => ['label' => 'Email', 'type' => 'email', 'required' => true, 'max' => 255],
            'c_password' => ['label' => 'Password', 'type' => 'password', 'required' => true],
        ],
    ],
    'builders' => [
        'title' => 'Builders', 'role' => 'builder', 'table' => 'builder', 'pk' => 'b_id',
        'list' => ['b_id' => 'ID', 'b_name' => 'Name', 'b_email' => 'Email', 'b_description' => 'Description', 'b_address' => 'Address', 'b_contactno' => 'Contact'],
        'search' => ['b_name', 'b_email', 'b_description', 'b_address', 'b_contactno'],
        'fields' => [
            'b_name' => ['label' => 'Name', 'required' => true, 'max' => 100],
            'b_description' => ['label' => 'Description', 'type' => 'textarea', 'full' => true],
            'b_email' => ['label' => 'Email', 'type' => 'email', 'required' => true, 'max' => 255],
            'b_address' => ['label' => 'Address', 'max' => 255, 'full' => true],
            'b_contactno' => ['label' => 'Contact number', 'max' => 15],
            'b_password' => ['label' => 'Password', 'type' => 'password', 'required' => true],
        ],
    ],
    'agencies' => [
        'title' => 'Agencies', 'role' => 'agency', 'table' => 'agency', 'pk' => 'ag_id',
        'list' => ['ag_id' => 'ID', 'ag_name' => 'Name', 'ag_contact_no' => 'Contact', 'ag_address' => 'Address', 'ag_email' => 'Email', 'ag_employee_no' => 'Employees'],
        'search' => ['ag_name', 'ag_contact_no', 'ag_address', 'ag_email'],
        'fields' => [
            'ag_name' => ['label' => 'Name', 'required' => true, 'max' => 100],
            'ag_contact_no' => ['label' => 'Contact number', 'type' => 'tel', 'max' => 20],
            'ag_address' => ['label' => 'Address', 'max' => 255, 'full' => true],
            'ag_email' => ['label' => 'Email', 'type' => 'email', 'required' => true, 'max' => 255],
            'ag_password' => ['label' => 'Password', 'type' => 'password', 'required' => true],
            'ag_employee_no' => ['label' => 'Number of employees', 'type' => 'number', 'step' => '1'],
        ],
    ],
];
