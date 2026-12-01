<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tblusuarios', function (Blueprint $table): void {
            $table->boolean('sin_acceso_verificado')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('tblusuarios', function (Blueprint $table): void {
            $table->dropColumn('sin_acceso_verificado');
        });
    }
};
