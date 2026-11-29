<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ie_pdf_informes_pendientes', function (Blueprint $table): void {
            $table->foreignId('informe_id')->primary()->constrained('ie_informes')->restrictOnDelete();
            $table->longText('pdf_base64');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ie_pdf_informes_pendientes');
    }
};
