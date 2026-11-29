<?php

use Illuminate\Support\Str;
use Pdo\Mysql;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    'default' => env('DB_CONNECTION', 'sqlite'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Below are all of the database connections defined for your application.
    | An example configuration is provided for each database system which
    | is supported by Laravel. You're free to add / remove connections.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
            'transaction_mode' => 'DEFERRED',
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            // Zona waktu sesi MySQL = WIB, supaya kolom TIMESTAMP (created_at dll.) selalu dibaca dalam WIB
            // apa pun zona waktu server hosting (CLAUDE.md bagian 2, langkah 8.3)
            'timezone' => env('DB_TIMEZONE', '+07:00'),
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                Mysql::ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        // Koneksi kedua ke database aplikasi lama (acjbuild_worklog). Hanya DIBACA oleh perintah migrasi:worklog (Tahap 8)
        'legacy' => [
            // Database lama juga MySQL
            'driver' => 'mysql',
            // Alamat server database lama (bawaan: sama dengan database utama)
            'host' => env('DB_LEGACY_HOST', env('DB_HOST', '127.0.0.1')),
            // Port server database lama
            'port' => env('DB_LEGACY_PORT', env('DB_PORT', '3306')),
            // Nama database lama
            'database' => env('DB_LEGACY_DATABASE', 'acjbuild_worklog'),
            // User database lama (cukup punya hak SELECT)
            'username' => env('DB_LEGACY_USERNAME', env('DB_USERNAME', 'root')),
            // Password database lama
            'password' => env('DB_LEGACY_PASSWORD', env('DB_PASSWORD', '')),
            // Karakter set sama dengan dump lama
            'charset' => 'utf8mb4',
            // Collation tabel lama
            'collation' => 'utf8mb4_general_ci',
            // Tanpa awalan nama tabel
            'prefix' => '',
            // Tidak strict, karena hanya dibaca
            'strict' => false,
            // Kolom TIMESTAMP lama dibaca apa adanya (UTC), lalu diubah ke Asia/Jakarta oleh perintah migrasi
            'timezone' => '+00:00',
        ],

        'mariadb' => [
            'driver' => 'mariadb',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                Mysql::ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
            // Zona waktu sesi PostgreSQL = WIB, supaya now() / CURRENT_TIMESTAMP di database sama dengan jam aplikasi
            // apa pun zona waktu server (pengganti 'timezone' => '+07:00' MySQL, CLAUDE.md bagian 2)
            'timezone' => env('DB_TIMEZONE', 'Asia/Jakarta'),
        ],

        // Koneksi ke database PostgreSQL aplikasi acj_nexus (Tahap 9). Hanya DIBACA oleh `php artisan salin:nexus`.
        // Bawaan: server, user, dan password sama dengan database utama, nama database acj_nexus
        'nexus' => [
            // PostgreSQL
            'driver' => 'pgsql',
            // Alamat server
            'host' => env('DB_NEXUS_HOST', env('DB_HOST', '127.0.0.1')),
            // Port
            'port' => env('DB_NEXUS_PORT', env('DB_PORT', '5432')),
            // Nama database acj_nexus
            'database' => env('DB_NEXUS_DATABASE', 'acj_nexus'),
            // User
            'username' => env('DB_NEXUS_USERNAME', env('DB_USERNAME', 'postgres')),
            // Password
            'password' => env('DB_NEXUS_PASSWORD', env('DB_PASSWORD', '')),
            // Karakter set
            'charset' => 'utf8',
            // Tanpa awalan nama tabel
            'prefix' => '',
            // Skema
            'search_path' => 'public',
            // SSL bila tersedia
            'sslmode' => 'prefer',
        ],

        // Koneksi ke database MySQL aplikasi ini sebelum pindah ke PostgreSQL (mis. simrs_new).
        // Hanya DIBACA oleh perintah `php artisan salin:mysql` (langkah 8.0) untuk menyalin data asli ke PostgreSQL
        'sumber' => [
            // Database sumber MySQL
            'driver' => 'mysql',
            // Alamat server MySQL
            'host' => env('DB_SUMBER_HOST', '127.0.0.1'),
            // Port MySQL
            'port' => env('DB_SUMBER_PORT', '3306'),
            // Nama database sumber
            'database' => env('DB_SUMBER_DATABASE', 'simrs_new'),
            // User MySQL (cukup hak SELECT)
            'username' => env('DB_SUMBER_USERNAME', 'root'),
            // Password MySQL
            'password' => env('DB_SUMBER_PASSWORD', ''),
            // Karakter set sama dengan database lama aplikasi ini
            'charset' => 'utf8mb4',
            // Collation sama dengan database lama aplikasi ini
            'collation' => 'utf8mb4_unicode_ci',
            // Tanpa awalan nama tabel
            'prefix' => '',
            // Strict seperti koneksi mysql aplikasi ini
            'strict' => true,
            // Zona waktu sesi WIB, supaya kolom TIMESTAMP dibaca dalam WIB lalu disimpan apa adanya di PostgreSQL
            'timezone' => '+07:00',
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-database-'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

    ],

];
