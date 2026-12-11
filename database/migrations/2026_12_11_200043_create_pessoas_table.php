<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Docentes e funcionários ativos da unidade (LOCALIZAPESSOA do replicado),
        // atualizados pelo comando computadores:sync
        Schema::create('pessoas', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('codpes')->unique();
            $table->string('nome');
            $table->string('vinculo', 20)->index(); // docente | funcionario
            $table->string('setor')->nullable();
            $table->string('funcao')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pessoas');
    }
};
