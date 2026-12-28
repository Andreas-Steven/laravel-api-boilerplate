<?php

declare(strict_types=1);

use App\Http\Controllers\V1\Employee\EmployeeCreateController;
use App\Http\Controllers\V1\Employee\EmployeeDataController;
use App\Http\Controllers\V1\Employee\EmployeeDeleteController;
use App\Http\Controllers\V1\Employee\EmployeeRestoreController;
use App\Http\Controllers\V1\Employee\EmployeeUpdateController;
use App\Http\Controllers\V1\Employee\EmployeeViewController;
use Illuminate\Support\Facades\Route;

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
        // Employee
        Route::get('/employee', EmployeeDataController::class)
            ->middleware('permission:employee.index');
        Route::post('/employee/data', EmployeeDataController::class)
            ->middleware('permission:employee.data');
        Route::get('/employee/{id}', EmployeeViewController::class)
            ->whereNumber('id')
            ->middleware('permission:employee.view');
        Route::post('/employee/create', EmployeeCreateController::class)
            ->middleware('permission:employee.create');
        Route::put('/employee/{id}', EmployeeUpdateController::class)
            ->whereNumber('id')
            ->middleware('permission:employee.update');
        Route::delete('/employee/{id}', EmployeeDeleteController::class)
            ->whereNumber('id')
            ->middleware('permission:employee.delete');
        Route::post('/employee/{id}/restore', EmployeeRestoreController::class)
            ->whereNumber('id')
            ->middleware('permission:employee.restore');
    });
