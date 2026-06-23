<?php

use App\Http\Controllers\DashboardController;

it('can instantiate DashboardController', function () {
    $controller = new DashboardController();
    expect($controller)->toBeInstanceOf(DashboardController::class);
});

it('returns dashboard view from index method directly', function () {
    $controller = new DashboardController();
    $view = $controller->index();
    
    expect($view->name())->toBe('dashboard');
});
