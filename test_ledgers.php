<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
$kernel = $app->make('Illuminate\Contracts\Http\Kernel');

$admin = \App\Models\AccountUser::where('role_id', 1)->first();
\Illuminate\Support\Facades\Auth::guard('account')->setUser($admin);
session(['account_user_id' => $admin->id, 'selected_hajj_season_id' => 1]);

$routes = [
    '/account/ledgers',
    '/account/agent_transactions',
    '/account/dashboard',
    '/account/clients',
    '/account/banks/report',
];

echo "Testing Account Panel Routes:\n";
foreach ($routes as $route) {
    $req = \Illuminate\Http\Request::create($route, 'GET');
    $req->setLaravelSession(app('session')->driver());
    $res = $kernel->handle($req);
    echo "{$route} -> Status: " . $res->getStatusCode() . "\n";
}
