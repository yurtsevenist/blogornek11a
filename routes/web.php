<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\ExceptionLogController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [BlogController::class, 'index'])->name('home');
Route::get('/about', [BlogController::class, 'about'])->name('about');
Route::get('/post', [BlogController::class, 'post'])->name('post');
Route::get('/post/{id}', [BlogController::class, 'postDetail'])->name('post.detail');
Route::get('/contact', [BlogController::class, 'contact'])->name('contact');

Route::view('/login', 'auth.login')->name('auth.login');
Route::post('/login', [AuthController::class, 'login'])->name('auth.login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::view('/register', 'auth.register')->name('auth.register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('auth.register.submit');
Route::view('/forgot-password', 'auth.forgot-password')->name('auth.forgot-password');
Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetCode'])
    ->middleware('throttle:3,1')->name('auth.forgot-password.send');
Route::get('/reset-password/{token}', [AuthController::class, 'showPasswordResetForm'])
    ->name('auth.password.reset.form');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])
    ->middleware('throttle:5,1')->name('auth.password.reset');

Route::middleware(['auth', 'content.manager'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
    Route::get('/posts', [BlogController::class, 'adminPosts'])->name('posts.index');
    Route::get('/posts/create', [BlogController::class, 'createPost'])->name('posts.create');
    Route::post('/posts/images/{token}', [BlogController::class, 'uploadPostImage'])->name('posts.images.upload');
    Route::post('/posts/images/import/{token}', [BlogController::class, 'importPostImage'])->name('posts.images.import');
    Route::post('/posts', [BlogController::class, 'storePost'])->name('posts.store');
    Route::get('/posts/{post}/preview', [BlogController::class, 'previewPost'])->name('posts.preview');
    Route::get('/posts/{post}/edit', [BlogController::class, 'editPost'])->name('posts.edit');
    Route::put('/posts/{post}', [BlogController::class, 'updatePost'])->name('posts.update');
    Route::delete('/posts/{post}', [BlogController::class, 'destroyPost'])->name('posts.destroy');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/logs', [ExceptionLogController::class, 'index'])->name('logs.index');
    Route::get('/logs/{log}', [ExceptionLogController::class, 'show'])->name('logs.show');
    Route::patch('/logs/{log}/resolve', [ExceptionLogController::class, 'resolve'])->name('logs.resolve');
    Route::patch('/logs/{log}/reopen', [ExceptionLogController::class, 'reopen'])->name('logs.reopen');
    Route::delete('/logs/{log}', [ExceptionLogController::class, 'destroy'])->name('logs.destroy');
});
