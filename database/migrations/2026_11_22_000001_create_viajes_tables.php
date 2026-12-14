<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas de la app de viajes y excursiones.
 * Cualquier miembro de un viaje puede crear excursiones y es su guía.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Teléfono opcional en la tabla de usuarios de Laravel
        Schema::table('users', function (Blueprint $table) {
            $table->string('telefono', 20)->nullable()->after('email');
        });

        // VIAJES
        Schema::create('viajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creador_id')->constrained('users');
            $table->string('titulo', 150);
            $table->string('destino', 150);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->char('codigo_acceso', 8)->unique();
            $table->timestamps();
        });

        // INSCRIPCIONES (miembros de cada viaje)
        Schema::create('inscripciones', function (Blueprint $table) {
            $table->foreignId('viaje_id')->constrained('viajes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('observaciones')->nullable(); // alergias, movilidad...
            $table->timestamps();
            $table->primary(['viaje_id', 'user_id']);
        });

        // EXCURSIONES: el guía tiene que ser miembro del viaje (FK compuesta)
        Schema::create('excursiones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('viaje_id');
            $table->unsignedBigInteger('guia_id');
            $table->string('titulo', 150);
            $table->text('descripcion')->nullable();
            $table->dateTime('fecha');
            $table->string('punto_encuentro', 200)->nullable();
            $table->enum('visibilidad', ['abierta', 'privada'])->default('privada');
            $table->timestamps();

            $table->unique(['id', 'viaje_id']);
            $table->foreign(['viaje_id', 'guia_id'])
                ->references(['viaje_id', 'user_id'])->on('inscripciones')
                ->cascadeOnDelete();
        });

        // PARTICIPACIONES: solo miembros del MISMO viaje que la excursión
        Schema::create('participaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('excursion_id');
            $table->unsignedBigInteger('viaje_id');
            $table->unsignedBigInteger('user_id');
            $table->enum('estado', ['invitado', 'aceptado', 'rechazado'])->default('invitado');
            $table->timestamps();

            $table->primary(['excursion_id', 'user_id']);
            $table->foreign(['excursion_id', 'viaje_id'])
                ->references(['id', 'viaje_id'])->on('excursiones')
                ->cascadeOnDelete();
            $table->foreign(['viaje_id', 'user_id'])
                ->references(['viaje_id', 'user_id'])->on('inscripciones')
                ->cascadeOnDelete();
        });

        // PARADAS de cada excursión
        Schema::create('paradas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excursion_id')->constrained('excursiones')->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->dateTime('hora')->nullable();
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();
            $table->unsignedSmallInteger('orden');
            $table->timestamps();
            $table->unique(['excursion_id', 'orden']);
        });

        // ASISTENCIAS: pasar lista en cada parada
        Schema::create('asistencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parada_id')->constrained('paradas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('presente')->default(false);
            $table->timestamps();
            $table->unique(['parada_id', 'user_id']);
        });

        // AVISOS del guía a los participantes
        Schema::create('avisos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('excursion_id')->constrained('excursiones')->cascadeOnDelete();
            $table->string('mensaje', 500);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos');
        Schema::dropIfExists('asistencias');
        Schema::dropIfExists('paradas');
        Schema::dropIfExists('participaciones');
        Schema::dropIfExists('excursiones');
        Schema::dropIfExists('inscripciones');
        Schema::dropIfExists('viajes');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('telefono');
        });
    }
};
