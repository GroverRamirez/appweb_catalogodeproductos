<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            $table->string('tipo_entrega', 30)->default('pickup')->after('estado');
            $table->decimal('costo_envio', 12, 2)->default(0)->after('descuento_monto');
            $table->string('ciudad_envio', 100)->nullable()->after('costo_envio');
            $table->text('direccion_envio')->nullable()->after('ciudad_envio');
            $table->text('referencia_envio')->nullable()->after('direccion_envio');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            $table->dropColumn([
                'tipo_entrega',
                'costo_envio',
                'ciudad_envio',
                'direccion_envio',
                'referencia_envio',
            ]);
        });
    }
};
