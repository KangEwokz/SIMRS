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

// Cek peringatan aktif untuk IP PC (prioritas ketat: 1. Kunci Layar, 2. Peringatan Pertama). Tanpa throttle: dipanggil ±20×/menit per PC
Route::get('client-alert/check', [ClientAlertApiController::class, 'check'])->name('api.client-alert.check');
// Lapor progres / selesainya Peringatan Pertama (Tahap 14.4, cara alternatif: durasi berkurang hanya saat tampil di layar PC).
// Dibatasi IP monitoring.agent_ip_izin dan HANYA menyentuh pengingat_klien (sama sekali tidak bisa menyentuh Kunci Layar).
Route::post('client-alert/peringatan-pertama/progres', [ClientAlertApiController::class, 'progresPeringatanPertama'])->name('api.client-alert.peringatan-pertama.progres');
