<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('computadores', function (Blueprint $table) {
            // patrimônio (replicado)
            $table->date('data_aquisicao')->nullable()->after('responsavel');
            $table->string('marca')->nullable()->after('data_aquisicao');
            $table->string('modelo')->nullable()->after('marca');
            // samba (domínio da FFLCH)
            $table->string('samba_hostname')->nullable();
            $table->dateTime('ultimo_login')->nullable();
            $table->string('sistema_operacional')->nullable();
            // withsecure (antivírus)
            $table->string('antivirus')->nullable();
            // copaco (rede)
            $table->string('ip')->nullable();
            $table->string('mac')->nullable();
            $table->string('local')->nullable();
            $table->string('descricao_rede')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('computadores', function (Blueprint $table) {
            $table->dropColumn([
                'data_aquisicao', 'marca', 'modelo',
                'samba_hostname', 'ultimo_login', 'sistema_operacional',
                'antivirus', 'ip', 'mac', 'local', 'descricao_rede',
            ]);
        });
    }
};
