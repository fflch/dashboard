<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nome de máquina -> patrimônio, para os nomes que a regra de Patrimonio::normalizar não resolve
        // (ex.: "049951", que pode ser 008.049951 ou 200.049951). Vale antes da regra, em todas as fontes.
        // Sem numpat: o sync verificou e não conseguiu resolver (observacao diz por quê); o admin pode completar.
        Schema::create('patrimonio_mapeamentos', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 100)->unique();                      // nome da máquina em minúsculas, sem o $ final
            $table->unsignedBigInteger('numpat')->nullable();
            $table->string('origem', 20);                               // manual (admin) ou automatico (sync)
            $table->string('observacao')->nullable();
            $table->unsignedInteger('codpes')->nullable();              // admin que gravou
            $table->dateTime('verificado_em')->nullable();              // última verificação automática
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patrimonio_mapeamentos');
    }
};
