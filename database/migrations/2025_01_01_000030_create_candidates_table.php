<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('address', 500)->nullable();
            $table->string('category', 160)->nullable();
            $table->string('rating', 40)->nullable();
            $table->string('link', 2048)->nullable();
            $table->string('map_link', 2048)->nullable();
            $table->json('data')->nullable();
            $table->boolean('chosen')->default(false);
            $table->timestamps();

            $table->index(['business_id', 'chosen']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
