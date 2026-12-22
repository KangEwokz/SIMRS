<?php

// Lokasi service provider modul Server Visitor
namespace Modules\ServerVisitor\Providers;

// Class dasar service provider Laravel
use Illuminate\Support\ServiceProvider;

// Provider modul Server Visitor: mendaftarkan folder tampilan blade dengan awalan "server-visitor::"
class ServerVisitorServiceProvider extends ServiceProvider
{
    // Dijalankan saat aplikasi mulai
    public function boot(): void
    {
        // Daftarkan view modul: view('server-visitor::server-visitor.index') → Modules/ServerVisitor/Resources/views/server-visitor/index.blade.php
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'server-visitor');
    }
}
