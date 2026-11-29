<?php

// ===== Route API (awalan /api, tanpa session & tanpa CSRF) =====
// Dipakai agent PowerShell di PC user untuk peringatan layar. Alamat & bentuk JSON SAMA dengan acj_nexus
// (/api/client-alert/*), jadi agent yang sudah terpasang cukup diganti alamat servernya.

// Controller API peringatan klien
use Modules\Monitoring\Http\Controllers\Api\ClientAlertApiController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Grup /api/client-alert, nama route api.client-alert.*, maksimal 120 permintaan per menit per IP (cegah banjir)
Route::prefix('client-alert')->name('api.client-alert.')->middleware('throttle:120,1')->group(function () {
    // Cek peringatan aktif untuk IP PC
    Route::get('check', [ClientAlertApiController::class, 'check'])->name('check');
    // Tandai peringatan sudah diterima agent
    Route::post('{id}/ack', [ClientAlertApiController::class, 'acknowledge'])->whereNumber('id')->name('ack');
});
