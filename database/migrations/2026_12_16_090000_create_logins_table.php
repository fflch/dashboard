<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Histórico dos logins nas máquinas (reports do Fleet). Só acumula: diferente de
        // fleet_resultados, nada daqui é apagado quando o login some do Fleet.
        Schema::create('logins', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('codpes')->nullable(); // null = conta que não é número USP
            $table->string('usuario', 150); // como veio do Fleet, ex.: SMBDOMAIN\5385361
            $table->unsignedInteger('host_id');
            $table->string('host_name', 100);
            $table->unsignedBigInteger('numpat')->nullable()->index();
            $table->dateTime('login_em'); // horário local da máquina
            $table->string('tipo', 50)->nullable(); // Local, Local (cache), Remoto (RDP)
            $table->string('origem', 20); // Login::ORIGENS
            $table->timestamps();

            $table->unique(['usuario', 'host_name', 'login_em', 'origem']);
            $table->index(['codpes', 'login_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logins');
    }
};
