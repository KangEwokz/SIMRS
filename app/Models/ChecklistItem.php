<?php

// Lokasi model di dalam aplikasi
namespace App\Models;

// Factory untuk membuat data dummy item checklist
use Database\Factories\ChecklistItemFactory;
// Query builder, dipakai di scope
use Illuminate\Database\Eloquent\Builder;
// Trait supaya model bisa memakai factory
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Class dasar model Eloquent
use Illuminate\Database\Eloquent\Model;
// Trait soft delete
use Illuminate\Database\Eloquent\SoftDeletes;

// Model master item checklist pekerjaan rutin (tabel checklist_item)
class ChecklistItem extends Model
{
    /** @use HasFactory<ChecklistItemFactory> */
    use HasFactory, SoftDeletes;

    // Nama tabel di database
    protected $table = 'checklist_item';

    // Kolom yang boleh diisi lewat create() / update()
    protected $fillable = ['nama', 'urutan', 'is_active'];

    // Ubah tipe data kolom secara otomatis
    protected function casts(): array
    {
        // Daftar kolom dan tipenya
        return [
            // Urutan dibaca sebagai angka
            'urutan' => 'integer',
            // is_active dibaca sebagai true / false
            'is_active' => 'boolean',
        ];
    }

    // Scope: hanya item aktif
    public function scopeAktif(Builder $query): void
    {
        // Saring yang is_active = true
        $query->where('is_active', true);
    }
}
