<?php

// login defaults, this will be different for the VM
return  [
    // 'host' =>  '127.0.0.1',
    'host' => 'database',
    'port' =>  '3306', // Yes I realize I don't need this, but it is better to be explicit
    'dbname' => 'docker',
    'charset' => 'utf8mb4', // Yes I realize I don't need this, but it is better to be explicit
    'username' => 'docker',
    'password' => 'docker'
];
