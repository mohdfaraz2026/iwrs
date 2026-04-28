<?php

return [
  'actions' => ['view', 'add', 'edit', 'delete'],

  'modules' => [
    'dashboard' => 'Dashboard',
    'profile' => 'Profile',
    'users' => 'Users',
    'studies' => 'Studies',
    'sites' => 'Sites',
    'site-directory' => 'Site Directory',
    'subjects' => 'Subjects',
    'visits' => 'Visits',
    'queries' => 'Queries',
    'visit-templates' => 'Visit Templates',
    'form-templates' => 'Form Templates',
    'sponsor-reports' => 'Sponsor Reports',
  ],

  'route_module_aliases' => [
    '' => 'dashboard',
    '/' => 'dashboard',
    'dashboard' => 'dashboard',
    'profile' => 'profile',
    'notifications' => 'dashboard',
    'update-profile' => 'profile',
    'studies' => 'studies',
    'sites' => 'sites',
    'site-directory' => 'site-directory',
    'subjects' => 'subjects',
    'visits' => 'visits',
    'queries' => 'queries',
    'visit-templates' => 'visit-templates',
    'form-templates' => 'form-templates',
    'logout' => null,
  ],
];
