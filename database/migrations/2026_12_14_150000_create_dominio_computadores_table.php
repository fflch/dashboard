<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Todos os objetos computer do domínio samba (LDAP), trocados inteiros a cada computadores:sync:
        // máquina apagada no domínio some daqui no sync seguinte. Os que não casam com o patrimônio
        // aparecem na aba Lista > "No domínio, fora do patrimônio".
        Schema::create('dominio_computadores', function (Blueprint $table) {
            $table->id();
            $table->string('hostname');                               // cn
            $table->string('conta');                                  // sAMAccountName, sem o $
            $table->unsignedBigInteger('numpat')->nullable()->index(); // extraído da conta ou do cn
            $table->dateTime('ultimo_login')->nullable();             // lastLogonTimestamp
            $table->dateTime('criado_em')->nullable();                // whenCreated
            $table->string('sistema_operacional')->nullable();
            $table->boolean('desativado')->default(false);           // userAccountControl ACCOUNTDISABLE
            $table->string('dn', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dominio_computadores');
    }
};
