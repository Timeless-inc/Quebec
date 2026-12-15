<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

// Leva os anexos já enviados do disco público para o privado. Os caminhos gravados no banco não mudam.
return new class extends Migration
{
    private const PASTAS = ['requerimentos_arquivos', 'anexos_finalizacao', 'profile-change-docs', 'profile-documents', 'demo-cradt'];

    public function up(): void
    {
        // Os testes migram antes de trocar os discos por falsos: não podem mexer nos arquivos reais.
        if (! app()->runningUnitTests()) {
            $this->mover('public', 'local');
        }
    }

    public function down(): void
    {
        if (! app()->runningUnitTests()) {
            $this->mover('local', 'public');
        }
    }

    public function mover(string $de, string $para): void
    {
        foreach (self::PASTAS as $pasta) {
            foreach (Storage::disk($de)->allFiles($pasta) as $arquivo) {
                $destino = Storage::disk($para)->path($arquivo);
                File::ensureDirectoryExists(dirname($destino));
                File::move(Storage::disk($de)->path($arquivo), $destino);
            }
        }
    }
};
