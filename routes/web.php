<?php
use App\Http\Controllers\Api\Web\Frontoffice\HomeController; 
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'home'])->name('home');
 