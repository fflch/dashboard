<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cópia local dos computadores ativos do patrimônio (BEMPATRIMONIADO do replicado),
        // atualizada pelo comando computadores:sync.
        Schema::create('computadores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('numpat')->unique();
            $table->string('tipo', 20)->index(); // computador | notebook
            $table->unsignedBigInteger('coditmmat');
            $table->unsignedInteger('codpes')->nullable()->index();
            $table->string('responsavel')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('computadores');
    }
};
