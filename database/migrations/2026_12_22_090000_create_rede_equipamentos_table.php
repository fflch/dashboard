<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cópia da API /api/equipamentos do rede.fflch.usp.br: os MACs alocados em alguma rede, com o
        // patrimônio cadastrado lá. Trocada inteira a cada computadores:sync.
        Schema::create('rede_equipamentos', function (Blueprint $table) {
            $table->id();
            $table->string('mac', 17)->index();                      // AA:BB:CC:DD:EE:FF
            $table->string('patrimonio', 50)->nullable();           // como está no rede (pode estar fora do formato)
            $table->unsignedBigInteger('numpat')->nullable()->index(); // o patrimônio desse texto (Patrimonio::extrair)
            $table->string('ip', 45)->nullable()->index();
            $table->unsignedInteger('vlan')->nullable();
            $table->string('rede')->nullable();                     // nome da rede no rede.fflch.usp.br
            $table->timestamps();
        });

        // IP que a máquina registrou no DNS do domínio (samba), para cruzar com o rede
        Schema::table('dominio_computadores', function (Blueprint $table) {
            $table->string('ip', 45)->nullable()->after('numpat');
            $table->dateTime('ip_registrado_em')->nullable()->after('ip'); // vazio: registro estático ou sem data
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rede_equipamentos');
        Schema::table('dominio_computadores', function (Blueprint $table) {
            $table->dropColumn(['ip', 'ip_registrado_em']);
        });
    }
};
