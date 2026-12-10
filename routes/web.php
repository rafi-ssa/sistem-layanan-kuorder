<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderChatController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\RiderController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\AdminChatController;
use Illuminate\Support\Facades\Route;

Route::get('/', [OrderController::class, 'index'])->name('kuorder.app');
Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
Route::post('/maps/cek-rute', [OrderController::class, 'cekRuteMaps'])->name('maps.cek_rute');
Route::post('/orders/{id}/chat', [OrderChatController::class, 'store'])->name('orders.chat.store');
Route::get('/admin-chat', [AdminChatController::class, 'index'])->name('admin_chat.index');
Route::post('/admin-chat', [AdminChatController::class, 'store'])->name('admin_chat.store');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/register', [AuthController::class, 'register'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');


Route::middleware('auth')->group(function () {
    Route::post('/orders/{id}/ambil', [OrderController::class, 'ambil'])->name('orders.ambil');
    Route::post('/orders/{id}/tolak', [OrderController::class, 'tolak'])->name('orders.tolak');
    Route::post('/orders/{id}/langkah', [OrderController::class, 'langkah'])->name('orders.langkah');
    Route::post('/orders/{id}/selesai', [OrderController::class, 'selesaikan'])->name('orders.selesai');
    Route::post('/orders/{id}/kembalikan', [OrderController::class, 'kembalikan'])->name('orders.kembalikan');
    Route::post('/orders/{id}/batal', [OrderController::class, 'batalkan'])->name('orders.batal');
    Route::post('/orders/{id}/tugaskan', [OrderController::class, 'tugaskan'])->name('orders.tugaskan');
    Route::post('/orders/{id}/alihkan', [OrderController::class, 'alihkan'])->name('orders.alihkan');
    Route::post('/orders/{id}/edit-alamat', [OrderController::class, 'editAlamat'])->name('orders.edit_alamat');
    Route::post('/orders/{id}/sesuaikan-ongkir', [OrderController::class, 'sesuaikanOngkir'])->name('orders.sesuaikan_ongkir');

    Route::post('/rider/profile', [RiderController::class, 'saveProfile'])->name('rider.profile');
    Route::post('/rider/online', [RiderController::class, 'toggleOnline'])->name('rider.online');
    Route::post('/setoran', [RiderController::class, 'catatSetoran'])->name('setoran.store');

    Route::put('/tarif', [SettingController::class, 'update'])->name('tarif.update');

    Route::post('/admin/users/{id}/verify', [AdminUserController::class, 'verify'])->name('admin.users.verify');
    Route::delete('/admin/users/{id}', [AdminUserController::class, 'reject'])->name('admin.users.reject');
    Route::post('/admin/riders/{id}/verifikasi-dokumen', [RiderController::class, 'verifikasiDokumen'])
    ->name('admin.riders.verifikasi_dokumen');
});
