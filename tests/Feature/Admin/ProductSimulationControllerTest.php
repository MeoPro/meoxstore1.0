<?php

use Illuminate\Support\Facades\Route;

it('removes product simulation routes from the admin panel', function () {
    expect(Route::has('admin.product-simulation.index'))->toBeFalse()
        ->and(Route::has('admin.product-simulation.update'))->toBeFalse()
        ->and(Route::has('admin.product-simulation.demo'))->toBeFalse();

    $this->get('/admin/product-simulation')->assertNotFound();
});
