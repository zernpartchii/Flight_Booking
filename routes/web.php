<?php

use App\Http\Controllers\AirlineController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('index');
});

Route::view('/login', 'login')->name('login');
Route::view('/register', 'register')->name('register');
Route::view('/index', 'index')->name('index');
Route::view('/feedback', 'feedback')->name('feedback');
Route::view('/about', 'about')->name('about');
Route::view('/resetPassword', 'resetPassword')->name('resetPassword');

Route::view('/admin/login', 'admin/login')->name('admin/login');
Route::view('/admin/index', 'admin/index')->name('admin/index');
Route::view('/admin/airlines', 'admin/airlines')->name('admin/airlines');
Route::view('/admin/list_flights', 'admin/list_flights')->name('admin/list_flights');
Route::view('/admin/add_flight', 'admin/add_flight')->name('admin/add_flight');

Route::view('/user/index', 'user/index')->name('user/index');
Route::view('/user/my_flight', 'user/my_flight')->name('user/my_flight');
Route::view('/user/tickets', 'user/tickets')->name('user/tickets');
Route::view('/user/feedback', 'user/feedback')->name('user/feedback');
Route::view('/user/about', 'user/about')->name('user/about');

Route::resource('airlines',AirlineController::class);

Route::get('/admin/airlines', [AirlineController::class, 'index'])->name('admin/airlines');


