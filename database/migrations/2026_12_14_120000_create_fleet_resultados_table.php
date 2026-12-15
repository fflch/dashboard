<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cópia local dos resultados dos reports do Fleet (osquery), atualizada pelo computadores:sync.
        // Uma linha por linha de resultado; as colunas variam de report para report e ficam em json.
        Schema::create('fleet_resultados', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('report_id')->index();
            $table->string('report');
            $table->unsignedInteger('host_id');
            $table->string('host_name');
            $table->unsignedBigInteger('numpat')->nullable()->index(); // extraído do host_name
            $table->json('colunas');
            $table->dateTime('coletado_em')->nullable(); // last_fetched do Fleet
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fleet_resultados');
    }
};
