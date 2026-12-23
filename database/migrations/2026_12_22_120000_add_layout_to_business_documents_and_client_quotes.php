<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_documents', function (Blueprint $table) {
            $table->string('layout', 20)->default('classic');
        });
        Schema::table('client_quotes', function (Blueprint $table) {
            $table->string('print_layout', 20)->default('classic');
        });
    }

    public function down(): void
    {
        Schema::table('client_quotes', fn (Blueprint $table) => $table->dropColumn('print_layout'));
        Schema::table('business_documents', fn (Blueprint $table) => $table->dropColumn('layout'));
    }
};
