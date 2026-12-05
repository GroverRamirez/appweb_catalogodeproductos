<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Columnas de cuenta corriente y crédito en ventas
        Schema::table('ventas', function (Blueprint $table) {
            $table->string('condicion_pago', 20)->default('contado')->after('metodo_pago');
            $table->string('estado_pago', 20)->default('pagado')->after('condicion_pago');
            $table->decimal('monto_pagado', 12, 2)->default(0)->after('estado_pago');
            $table->decimal('saldo_pendiente', 12, 2)->default(0)->after('monto_pagado');
            $table->date('fecha_limite_pago')->nullable()->after('saldo_pendiente');

            $table->index('condicion_pago');
            $table->index('estado_pago');
        });

        // Asegurar que las ventas previas tengan monto_pagado = total y saldo_pendiente = 0
        DB::table('ventas')->update([
            'condicion_pago' => 'contado',
            'estado_pago' => 'pagado',
            'monto_pagado' => DB::raw('total'),
            'saldo_pendiente' => 0,
        ]);

        // 2. Parámetros de crédito en clientes
        Schema::table('clientes', function (Blueprint $table) {
            $table->decimal('limite_credito', 12, 2)->default(0)->after('notas');
            $table->unsignedSmallInteger('dias_credito')->default(30)->after('limite_credito');
        });

        // 3. Tabla de abonos parciales y pagos a cuentas corrientes
        Schema::create('venta_pagos', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('numero_recibo_pago')->unique();
            $table->foreignId('venta_id')->constrained('ventas')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('caja_sesion_id')->nullable()->constrained('caja_sesiones')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('monto', 12, 2);
            $table->string('metodo_pago', 20);
            $table->string('comprobante_numero', 50)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index(['cliente_id', 'created_at']);
            $table->index(['venta_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('venta_pagos');

        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn(['limite_credito', 'dias_credito']);
        });

        Schema::table('ventas', function (Blueprint $table) {
            $table->dropIndex(['condicion_pago']);
            $table->dropIndex(['estado_pago']);
            $table->dropColumn([
                'condicion_pago',
                'estado_pago',
                'monto_pagado',
                'saldo_pendiente',
                'fecha_limite_pago',
            ]);
        });
    }
};
