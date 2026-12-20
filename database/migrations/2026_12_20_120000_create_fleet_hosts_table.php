<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hosts cadastrados no Fleet (GET /api/v1/fleet/hosts), trocados inteiros a cada computadores:sync.
        // Diferente dos reports, traz todos os hosts, inclusive os offline, com IP, MAC e hardware.
        Schema::create('fleet_hosts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('host_id')->unique();               // id no Fleet
            $table->string('hostname');                                 // ex.: 008-049408.smbdomain.fflch.usp.br
            $table->string('display_name')->nullable();                 // nome que aparece nos reports (host_name)
            $table->string('computer_name')->nullable();
            $table->unsignedBigInteger('numpat')->nullable()->index();  // extraído do nome
            $table->string('ip', 50)->nullable();                       // primary_ip
            $table->string('mac', 50)->nullable();                      // primary_mac
            $table->string('status', 20)->nullable();                   // online, offline...
            $table->dateTime('visto_em')->nullable();                   // seen_time
            $table->string('sistema')->nullable();                      // os_version
            $table->string('fabricante')->nullable();
            $table->string('modelo')->nullable();
            $table->string('serial')->nullable();
            $table->json('dados');                                      // o host inteiro, como veio da API
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fleet_hosts');
    }
};
