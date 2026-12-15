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
    'bootstrap_admins' => ['76285', '76297'],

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
        'Profiles and submissions' => [
            'profiles.view-all' => 'See everything on anyone\'s profile, including private details',
            'submissions.manage-all' => 'View, edit and delete any user\'s submissions from their profile',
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
        'System Admin' => [
            'description' => 'Runs the system: users, roles, budget years and every user\'s submissions. Cannot give or remove Super Admin.',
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
