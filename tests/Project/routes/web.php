<?php

use Acme\Fixture\Http\Controllers\ShowOrderController;
use Acme\Fixture\Routes\Web;
use Illuminate\Support\Facades\Route;

Route::get(Web::orderPattern->value, ShowOrderController::class);
