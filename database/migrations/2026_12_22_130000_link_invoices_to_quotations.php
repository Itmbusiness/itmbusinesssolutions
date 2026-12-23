<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_documents', function (Blueprint $table) {
            $table->foreignId('quotation_id')->nullable()->constrained('business_documents')->restrictOnDelete();
            $table->unique('quotation_id');
        });
    }

    public function down(): void
    {
        Schema::table('business_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quotation_id');
        });
    }
};
