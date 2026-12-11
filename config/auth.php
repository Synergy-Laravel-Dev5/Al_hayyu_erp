<?php

use App\Models\User;
use App\Models\CompanyLogin;
use App\Models\AccountUser;
use App\Models\AppPanel\AppUser;

return [

    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],

    'guards' => [

        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'company' => [
            'driver' => 'session',
            'provider' => 'company_logins',
        ],

        'account' => [
            'driver' => 'session',
            'provider' => 'account_users',
        ],

        'app_user' => [
            'driver' => 'session',
            'provider' => 'al_afuw_users',
        ],

        'tsl' => [
            'driver' => 'session',
            'provider' => 'al_afuw_users',
        ],

        'sanctum' => [
            'driver' => 'session',
            'provider' => 'al_afuw_users',
        ],

    ],

    'providers' => [

        'users' => [
            'driver' => 'eloquent',
            'model' => User::class,
        ],

        'company_logins' => [
            'driver' => 'eloquent',
            'model' => CompanyLogin::class,
        ],

        'account_users' => [
            'driver' => 'eloquent',
            'model' => App\Models\AccountUser::class,
        ],

        'al_afuw_users' => [
            'driver' => 'eloquent',
            'model' => App\Models\AppPanel\User::class,
        ],

    ],

    'passwords' => [

        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],

    ],

    'password_timeout' => 10800,

];
