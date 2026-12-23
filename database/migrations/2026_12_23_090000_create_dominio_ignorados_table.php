<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Máquinas do domínio que não são estações (ex.: antigos controladores do domínio): cadastradas pelo admin,
        // nunca aparecem em Necessário ação
        Schema::create('dominio_ignorados', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 100)->unique();          // nome da máquina em minúsculas, sem o $ final
            $table->string('motivo')->nullable();
            $table->unsignedInteger('codpes')->nullable();  // admin que cadastrou
            $table->timestamps();
        });

        DB::table('dominio_ignorados')->insert([
            'nome' => 'sambadcdebian11',
            'motivo' => 'Antigo controlador do domínio',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('dominio_ignorados');
    }
};
