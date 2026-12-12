<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CommentsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReactionController;
use Illuminate\Support\Facades\Auth;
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

Auth::routes();

// Open to everyone
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::view('/rules', 'rules')->name('rules');
Route::get('/discussions/create', [PageController::class, 'create'])->name('discussions.create');
Route::get('/discussions/{id}', [PageController::class, 'show'])->name('discussions.show');
Route::get('/members/{id}', [ProfileController::class, 'show'])->name('members.show');

// Members
Route::middleware('auth')->group(function () {
    Route::post('/discussions/create', [PageController::class, 'store'])->name('discussions.store')->middleware('throttle:discussions');
    Route::get('/discussions/edit/{id}', [PageController::class, 'edit'])->name('discussions.edit');
    Route::post('/discussions/edit/{id}', [PageController::class, 'update'])->name('discussions.update');
    Route::delete('/discussions/{id}', [PageController::class, 'destroy'])->name('discussions.delete');

    Route::post('/comments/post', [CommentsController::class, 'post'])->name('post.comment')->middleware('throttle:comments');
    Route::patch('/comments/{id}', [CommentsController::class, 'update'])->name('comments.update');
    Route::delete('/comments/{id}', [CommentsController::class, 'destory'])->name('delete.comment');
    Route::post('/comments/{id}/best', [CommentsController::class, 'best'])->name('comments.best');

    Route::post('/discussions/{id}/save', [ReactionController::class, 'save'])->name('discussions.save');
    Route::get('/saved', [ReactionController::class, 'saved'])->name('saved');
    Route::middleware('throttle:reactions')->whereIn('type', ['discussion', 'comment'])->group(function () {
        Route::post('/like/{type}/{id}', [ReactionController::class, 'like'])->name('like');
        Route::post('/report/{type}/{id}', [ReactionController::class, 'report'])->name('report');
    });

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/settings', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/settings', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/settings/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::delete('/settings', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admins
Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/discussions/{id}/approve', [Admin\DiscussionController::class, 'approve'])->name('discussions.approve');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [Admin\DiscussionController::class, 'index'])->name('waiting');
        Route::post('/discussions/{id}/reject', [Admin\DiscussionController::class, 'reject'])->name('reject');
        Route::post('/discussions/{id}/pin', [Admin\DiscussionController::class, 'pin'])->name('pin');
        Route::post('/discussions/{id}/lock', [Admin\DiscussionController::class, 'lock'])->name('lock');

        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports');
        Route::post('/reports/{id}/dismiss', [Admin\ReportController::class, 'dismiss'])->name('reports.dismiss');
        Route::post('/reports/{id}/remove', [Admin\ReportController::class, 'remove'])->name('reports.remove');

        Route::get('/members', [Admin\UserController::class, 'index'])->name('users');
        Route::post('/members/{id}/role', [Admin\UserController::class, 'role'])->name('users.role');
        Route::post('/members/{id}/suspend', [Admin\UserController::class, 'suspend'])->name('users.suspend');

        Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories');
        Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::patch('/categories/{id}', [Admin\CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{id}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');
    });
});
