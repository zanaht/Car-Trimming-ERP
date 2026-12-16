<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('vehiculos', 'matricula')) {
            Schema::table('vehiculos', function (Blueprint $table) {
                $table->string('matricula', 15)->nullable()->after('modelo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('vehiculos', 'matricula')) {
            Schema::table('vehiculos', function (Blueprint $table) {
                $table->dropColumn('matricula');
            });
        }
    }
};
