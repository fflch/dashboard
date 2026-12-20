<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Para as máquinas do domínio cujo patrimônio não está entre os computadores ativos: o que o
        // patrimônio diz desse número (baixado, outro tipo de bem...) e quem é o responsável
        Schema::table('dominio_computadores', function (Blueprint $table) {
            $table->string('patrimonio_situacao', 30)->nullable()->after('numpat'); // stabem: Ativo, Baixado...
            $table->boolean('patrimonio_computador')->nullable()->after('patrimonio_situacao'); // é computador/notebook?
            $table->string('patrimonio_descricao')->nullable()->after('patrimonio_computador'); // marca e modelo
            $table->unsignedInteger('patrimonio_codpes')->nullable()->after('patrimonio_descricao');
            $table->string('patrimonio_responsavel')->nullable()->after('patrimonio_codpes');
        });
    }

    public function down(): void
    {
        Schema::table('dominio_computadores', function (Blueprint $table) {
            $table->dropColumn(['patrimonio_situacao', 'patrimonio_computador', 'patrimonio_descricao', 'patrimonio_codpes', 'patrimonio_responsavel']);
        });
    }
};
