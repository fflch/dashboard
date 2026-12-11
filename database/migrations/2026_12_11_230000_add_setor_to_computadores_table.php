<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('computadores', function (Blueprint $table) {
            // setor do responsável (LOCALIZAPESSOA), copiado no sync para agrupar e filtrar
            $table->string('setor')->nullable()->after('vinculo')->index();
        });
    }

    public function down(): void
    {
        Schema::table('computadores', function (Blueprint $table) {
            $table->dropColumn('setor');
        });
    }
};
