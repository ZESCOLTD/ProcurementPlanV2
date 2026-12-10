<?php

/*
|--------------------------------------------------------------------------
| Access control
|--------------------------------------------------------------------------
|
| The roles and permissions themselves live in the database (Spatie), and are managed on the
| Administration > Roles and Users screens. This file only describes what the application checks
| for, and the roles created by `php artisan access:install`.
|
*/

return [

    /* Holds every permission automatically, and cannot be renamed or deleted. */
    'super_admin_role' => 'Super Admin',

    /*
     * Staff man numbers made Super Admin by `access:install`. Until somebody holds the Super Admin
     * role in the database they are also treated as Super Admin, so nobody can be locked out.
     */
    'bootstrap_admins' => ['76285'],

    /* Every permission the application checks, grouped for the Roles screen. name => description */
    'permissions' => [
        'Budget years' => [
            'budgets.manage' => 'Add and edit budget years',
        ],
        'Administration' => [
            'users.view' => 'See the list of users and their roles',
            'users.manage' => 'Assign roles to users, suspend and restore users',
            'roles.manage' => 'Create, edit and delete roles',
        ],
    ],

    /*
     * Roles created by `access:install`. These cannot be renamed or deleted, but their permissions
     * can be changed on the Roles screen (a re-run of the install never overwrites that).
     */
    'roles' => [
        'Super Admin' => [
            'description' => 'Everything, including users and roles.',
            'permissions' => '*',
        ],
        'Budget Administrator' => [
            'description' => 'Manages budget years.',
            'permissions' => ['budgets.manage'],
        ],
        'Planner' => [
            'description' => 'Prepares and uploads submissions.',
            'permissions' => [],
        ],
        'Viewer' => [
            'description' => 'Read only.',
            'permissions' => [],
        ],
    ],

];
