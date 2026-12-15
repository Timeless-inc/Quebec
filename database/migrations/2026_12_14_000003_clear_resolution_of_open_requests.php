<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Pedidos em aberto que a pendência tinha marcado como resolvidos.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('requerimentos')
            ->whereNotIn('status', ['finalizado', 'indeferido'])
            ->update(['resolved_at' => null, 'tempoResolucao' => null]);
    }

    public function down(): void
    {
        // Sem volta: as datas apagadas não representavam uma resolução.
    }
};
