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
        Schema::create('scraped_animals', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->string('source_url', 500)->unique();
            $table->string('title', 500);
            $table->text('content');
            $table->date('capture_date')->nullable()->index();
            $table->json('images');
            $table->json('source_images');
            $table->dateTime('scraped_at')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scraped_animals');
    }
};
