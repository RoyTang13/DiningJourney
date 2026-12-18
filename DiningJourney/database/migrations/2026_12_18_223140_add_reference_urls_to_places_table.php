<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->string('official_website', 2048)->nullable()->after('image_path');
            $table->string('official_website_label', 80)->nullable()->after('official_website');
            $table->string('wikipedia_url', 2048)->nullable()->after('official_website_label');
            $table->string('tripadvisor_url', 2048)->nullable()->after('wikipedia_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->dropColumn([
                'official_website',
                'official_website_label',
                'wikipedia_url',
                'tripadvisor_url',
            ]);
        });
    }
};
