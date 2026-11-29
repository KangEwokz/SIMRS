<?php

// ===== Route API (awalan /api, tanpa session & tanpa CSRF) =====
// Dipakai agent di PC user (nexus-agent, Program.cs) yang mengecek peringatan setiap 3 detik.
// Alamat & bentuk JSON SAMA dengan acj_nexus, jadi agent yang sudah terpasang cukup diganti alamat servernya.
// Agent HANYA memanggil /check. Endpoint ack & report acj_nexus sengaja TIDAK dibuat: agent tidak memakainya,
// dan ack tanpa login bisa dipakai siapa saja untuk membuka layar tanpa mengisi Form Penyalahgunaan Internet.

// Controller API peringatan klien
use Modules\Monitoring\Http\Controllers\Api\ClientAlertApiController;
// Facade untuk mendaftarkan route
use Illuminate\Support\Facades\Route;

// Cek peringatan aktif untuk IP PC. Tanpa throttle: dipanggil ±20×/menit per PC dan cukup 1 query ber-index
Route::get('client-alert/check', [ClientAlertApiController::class, 'check'])->name('api.client-alert.check');
