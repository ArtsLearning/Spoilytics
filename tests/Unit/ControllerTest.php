<?php

use App\Http\Controllers\Controller;

it('can instantiate base controller', function () {
    $controller = new class extends Controller {};
    
    expect($controller)->toBeInstanceOf(Controller::class);
});
