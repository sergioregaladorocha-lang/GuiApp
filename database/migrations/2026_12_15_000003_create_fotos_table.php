<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Fotos de la galería de cada viaje
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fotos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viaje_id')->constrained('viajes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('ruta');       // foto reducida (para verla a pantalla completa)
            $table->string('miniatura');  // versión pequeña para la cuadrícula
            $table->timestamps();
            $table->index(['viaje_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fotos');
    }
};
