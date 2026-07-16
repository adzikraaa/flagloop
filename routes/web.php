<?php

use App\Livewire\AuditLog\Index as AuditLogIndex;
use App\Livewire\Flags\Index as FlagsIndex;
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

Route::redirect('/', '/flags');

Route::middleware('auth')->group(function () {
    Route::get('/flags', FlagsIndex::class)->name('flags.index');
    Route::get('/audit-log', AuditLogIndex::class)->name('audit-log.index');
});

require __DIR__.'/auth.php';
