<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('computadores', function (Blueprint $table) {
            // vínculo do responsável: docente | funcionario | outro
            $table->string('vinculo', 20)->default('outro')->index()->after('responsavel');
        });
    }

    public function down(): void
    {
        Schema::table('computadores', function (Blueprint $table) {
            $table->dropColumn('vinculo');
        });
    }
};
