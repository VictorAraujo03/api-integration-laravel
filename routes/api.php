<?php

use App\Http\Controllers\CepLookupController;
use Illuminate\Support\Facades\Route;

Route::get('/cep/{cep}', CepLookupController::class); // GET /api/cep/01001000

Route::post('/ceps', [CepLookupController::class, 'multiple']); // POST /api/ceps with JSON body {"ceps": ["01001000", "02002000"]}


