<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Los registros existentes se conservan: el teléfono se captura al editarlos.
        // También funciona si una ejecución anterior ya creó la columna o el índice.
        if (! Schema::hasColumn('cliente', 'telefono')) {
            Schema::table('cliente', function (Blueprint $table) {
                $table->string('telefono', 10)->nullable();
            });
        }

        if (! Schema::hasIndex('cliente', 'cliente_registro_unico')) {
            Schema::table('cliente', function (Blueprint $table) {
                $table->unique([
                    'nombre',
                    'primer_apellido',
                    'segundo_apellido',
                    'telefono',
                ], 'cliente_registro_unico');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('cliente', 'cliente_registro_unico')) {
            Schema::table('cliente', function (Blueprint $table) {
                $table->dropUnique('cliente_registro_unico');
            });
        }

        if (Schema::hasColumn('cliente', 'telefono')) {
            Schema::table('cliente', function (Blueprint $table) {
                $table->dropColumn('telefono');
            });
        }
    }
};
