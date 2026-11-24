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
        Schema::create('zvirata', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->uuid('uid')->primary();
            $table->string('name', 255);
            $table->text('content');
            $table->decimal('price', 10, 2);
            $table->string('image', 500)->nullable();
            $table->dateTime('datum_pridani')->index('idx_zvirata_datum');
            $table->enum('stav', ['available', 'reserved', 'sold'])
                ->default('available')
                ->index('idx_zvirata_stav');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zvirata');
    }
};
