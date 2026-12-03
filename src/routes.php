<?php

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use KnightSwarm\LaravelSaml\Controllers\SamlController;

$loginRoute = (string) Config::get('laravel-saml.routes.login', 'login');
$logoutRoute = (string) Config::get('laravel-saml.routes.logout', 'logout');

Route::get($loginRoute, [SamlController::class, 'login']);
Route::get($logoutRoute, [SamlController::class, 'logout']);