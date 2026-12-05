<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sesiones / turnos de caja diaria en el POS
        Schema::create('caja_sesiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('monto_apertura', 12, 2)->default(0);
            $table->timestamp('abierto_en');
            $table->timestamp('cerrado_en')->nullable();
            $table->foreignId('cerrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('estado', 20)->default('abierta')->comment('abierta, cerrada');

            // Conteo real reportado al momento del arqueo/cierre
            $table->decimal('monto_cierre_efectivo', 12, 2)->nullable();
            $table->decimal('monto_cierre_qr', 12, 2)->nullable();
            $table->decimal('monto_cierre_transferencia', 12, 2)->nullable();

            // Totales esperados calculados por el sistema
            $table->decimal('total_esperado_efectivo', 12, 2)->nullable();
            $table->decimal('total_esperado_qr', 12, 2)->nullable();
            $table->decimal('total_esperado_transferencia', 12, 2)->nullable();

            // Diferencia / descuadre (Real - Esperado)
            $table->decimal('diferencia_efectivo', 12, 2)->nullable();
            $table->decimal('diferencia_total', 12, 2)->nullable();

            $table->text('notas_apertura')->nullable();
            $table->text('notas_cierre')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'estado']);
            $table->index('estado');
        });

        // Movimientos de caja chica / caja menor (ingresos y egresos extraordinarios)
        Schema::create('caja_movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caja_sesion_id')->constrained('caja_sesiones')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo', 20)->comment('ingreso, egreso');
            $table->decimal('monto', 12, 2);
            $table->string('metodo_pago', 20)->default('efectivo')->comment('efectivo, qr, transferencia');
            $table->string('concepto');
            $table->string('comprobante_numero')->nullable();
            $table->timestamps();

            $table->index('caja_sesion_id');
        });

        // Enlazar ventas con la sesión de caja activa
        Schema::table('ventas', function (Blueprint $table) {
            $table->foreignId('caja_sesion_id')->nullable()->after('consulta_id')->constrained('caja_sesiones')->nullOnDelete();
        });

        // Soporte de números de serie y garantías
        Schema::table('productos', function (Blueprint $table) {
            $table->boolean('requiere_serie')->default(false)->after('destacado');
            $table->unsignedSmallInteger('meses_garantia')->default(0)->after('requiere_serie');
        });

        Schema::table('venta_items', function (Blueprint $table) {
            $table->text('numero_serie')->nullable()->after('producto_codigo_copia');
            $table->unsignedSmallInteger('meses_garantia')->default(0)->after('numero_serie');
        });
    }

    public function down(): void
    {
        Schema::table('venta_items', function (Blueprint $table) {
            $table->dropColumn(['numero_serie', 'meses_garantia']);
        });

        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['requiere_serie', 'meses_garantia']);
        });

        Schema::table('ventas', function (Blueprint $table) {
            $table->dropForeign(['caja_sesion_id']);
            $table->dropColumn('caja_sesion_id');
        });

        Schema::dropIfExists('caja_movimientos');
        Schema::dropIfExists('caja_sesiones');
    }
};
