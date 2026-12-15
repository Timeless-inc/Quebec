<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Os cargos que já existem continuam consultando e decidindo; administrar é liberado um a um.
        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('can_consult')->default(true);
            $table->boolean('can_decide')->default(true);
            $table->boolean('can_administer')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn(['can_consult', 'can_decide', 'can_administer']);
        });
    }
};
