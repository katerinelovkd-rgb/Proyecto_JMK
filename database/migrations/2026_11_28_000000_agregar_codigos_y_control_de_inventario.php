<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Permite recuperar una migración que falló después de crear algunas columnas.
        if (! Schema::hasColumn('users', 'codigo_usuario')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('codigo_usuario', 30)->nullable();
            });
        }

        if (! Schema::hasIndex('users', 'users_codigo_usuario_unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('codigo_usuario');
            });
        }

        // Los registros previos no se alteran ni descuentan retroactivamente.
        if (! Schema::hasColumn('detalle_pedido', 'cantidad_descontada')) {
            Schema::table('detalle_pedido', function (Blueprint $table) {
                $table->unsignedInteger('cantidad_descontada')->default(0);
            });
        }

        DB::table('users')->whereNull('codigo_usuario')->select('id')->chunkById(100, function ($usuarios) {
            foreach ($usuarios as $usuario) {
                DB::table('users')->where('id', $usuario->id)
                    ->update(['codigo_usuario' => 'USR-'.Str::ulid()]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('detalle_pedido', 'cantidad_descontada')) {
            Schema::table('detalle_pedido', function (Blueprint $table) {
                $table->dropColumn('cantidad_descontada');
            });
        }

        if (Schema::hasIndex('users', 'users_codigo_usuario_unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['codigo_usuario']);
            });
        }

        if (Schema::hasColumn('users', 'codigo_usuario')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('codigo_usuario');
            });
        }
    }
};
