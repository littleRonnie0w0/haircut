<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('RESERVA', function (Blueprint $table) {
            $table->integer('id_usuario')->nullable()->change();
            $table->string('nombre_invitado', 150)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('RESERVA')->whereNull('id_usuario')->exists()) {
            throw new RuntimeException('Hay citas sin cuenta. Asócialas a sus clientes antes de revertir la migración.');
        }
        Schema::table('RESERVA', function (Blueprint $table) {
            $table->integer('id_usuario')->nullable(false)->change();
            $table->dropColumn('nombre_invitado');
        });
    }
};
