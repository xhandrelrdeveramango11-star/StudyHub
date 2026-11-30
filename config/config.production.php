<?php
// Settings for InfinityFree. Fill these in from your InfinityFree control panel
// (MySQL Databases section). Do NOT use localhost here.
return [
    'db_host'    => 'sqlXXX.infinityfree.com',   // "MySQL Hostname" shown in the panel
    'db_name'    => 'if0_XXXXXXXX_studyhub',     // full name including the prefix
    'db_user'    => 'if0_XXXXXXXX',              // "MySQL Username"
    'db_pass'    => 'YOUR_VPANEL_PASSWORD',
    'db_charset' => 'utf8mb4',
    'base_url'   => '',                          // '' if the site is at the domain root
    'debug'      => false,                       // never show raw errors to visitors
];
