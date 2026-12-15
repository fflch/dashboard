<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // O copaco deixou de ser fonte: IP e MAC agora vêm do Fleet (tabela fleet_resultados)
    public function up(): void
    {
        Schema::table('computadores', function (Blueprint $table) {
            $table->dropColumn(['ip', 'mac', 'local', 'descricao_rede']);
        });
    }

    public function down(): void
    {
        Schema::table('computadores', function (Blueprint $table) {
            $table->string('ip')->nullable();
            $table->string('mac')->nullable();
            $table->string('local')->nullable();
            $table->string('descricao_rede')->nullable();
        });
    }
};
