<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Gastos compartidos de cada viaje.
// Los importes se guardan en CÉNTIMOS (enteros) para evitar errores de redondeo.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gastos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('viaje_id');
            $table->foreignId('creado_por')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('pagado_por');
            $table->string('concepto', 150);
            $table->unsignedInteger('importe_centimos');
            $table->enum('tipo', ['gasto', 'pago'])->default('gasto'); // "pago" = saldar una deuda
            $table->timestamps();

            $table->unique(['id', 'viaje_id']);
            $table->foreign('viaje_id')->references('id')->on('viajes')->cascadeOnDelete();
            // Quien paga tiene que ser miembro del viaje
            $table->foreign(['viaje_id', 'pagado_por'])
                ->references(['viaje_id', 'user_id'])->on('inscripciones')
                ->cascadeOnDelete();
        });

        // Entre quiénes se reparte cada gasto y cuánto le toca a cada uno
        Schema::create('gasto_participantes', function (Blueprint $table) {
            $table->unsignedBigInteger('gasto_id');
            $table->unsignedBigInteger('viaje_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('parte_centimos');

            $table->primary(['gasto_id', 'user_id']);
            $table->foreign(['gasto_id', 'viaje_id'])
                ->references(['id', 'viaje_id'])->on('gastos')
                ->cascadeOnDelete();
            // Solo se puede repartir entre miembros del mismo viaje
            $table->foreign(['viaje_id', 'user_id'])
                ->references(['viaje_id', 'user_id'])->on('inscripciones')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gasto_participantes');
        Schema::dropIfExists('gastos');
    }
};
