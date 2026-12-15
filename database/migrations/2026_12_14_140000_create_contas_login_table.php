<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quem aparece nos logins das máquinas (conta do domínio = número USP), com o vínculo
        // vindo do replicado (LOCALIZAPESSOA de qualquer unidade). Atualizada pelo computadores:sync.
        Schema::create('contas_login', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('codpes')->unique();
            $table->string('nome')->nullable();
            $table->string('tipo', 20)->index(); // docente | funcionario | estagiario | outro
            $table->string('vinculo')->nullable(); // tipvinext principal, ex.: Aluno de Graduação
            $table->string('setor')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contas_login');
    }
};
