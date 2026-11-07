<?php

// Lokasi class test fitur
namespace Tests\Feature;

// Class dasar test Laravel
use Tests\TestCase;

// Test halaman awal aplikasi
class ExampleTest extends TestCase
{
    // Halaman awal "/" harus mengarahkan ke dashboard
    public function test_halaman_awal_diarahkan_ke_dashboard(): void
    {
        // Buka halaman awal
        $response = $this->get('/');

        // Pastikan diarahkan ke /dashboard
        $response->assertRedirect('/dashboard');
    }
}
