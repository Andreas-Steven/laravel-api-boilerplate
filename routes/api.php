<?php

declare(strict_types=1);

use App\Http\Controllers\V1\Example\ExampleCreateController;
use App\Http\Controllers\V1\Example\ExampleDataController;
use App\Http\Controllers\V1\Example\ExampleDeleteController;
use App\Http\Controllers\V1\Example\ExampleRestoreController;
use App\Http\Controllers\V1\Example\ExampleUpdateController;
use App\Http\Controllers\V1\Example\ExampleViewController;
use Illuminate\Support\Facades\Route;

// [module-generator:imports]

/*
|--------------------------------------------------------------------------
| API Routes — v1
|--------------------------------------------------------------------------
|
| Pola endpoint per resource konsisten dengan proyek Yii3:
|   GET    /x                 — list + pagination
|   POST   /x/data            — list + pagination (filter kompleks via body)
|   GET    /x/{id}            — detail
|   POST   /x/create          — create
|   PUT    /x/{id}            — update
|   DELETE /x/{id}            — soft delete
|   POST   /x/{id}/restore    — restore
|
| Permission dideklarasikan per-route sebagai parameter middleware
| 'permission:x.y' — padanan defaults(['permission' => ...]) di Yii3.
|
*/

Route::prefix('v1')
    ->middleware(['jwt', 'request-params'])
    ->group(function () {

        // Example
        Route::get('/example', ExampleDataController::class)
            ->middleware('permission:example.index');
        Route::post('/example/data', ExampleDataController::class)
            ->middleware('permission:example.data');
        Route::get('/example/{id}', ExampleViewController::class)
            ->whereNumber('id')
            ->middleware('permission:example.view');
        Route::post('/example/create', ExampleCreateController::class)
            ->middleware('permission:example.create');
        Route::put('/example/{id}', ExampleUpdateController::class)
            ->whereNumber('id')
            ->middleware('permission:example.update');
        Route::delete('/example/{id}', ExampleDeleteController::class)
            ->whereNumber('id')
            ->middleware('permission:example.delete');
        Route::post('/example/{id}/restore', ExampleRestoreController::class)
            ->whereNumber('id')
            ->middleware('permission:example.restore');
        // [module-generator:routes]
    });
