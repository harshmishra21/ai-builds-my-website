<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fact_conflicts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('key', 64);
            $table->foreignId('resolved_fact_id')->nullable()->constrained('facts')->nullOnDelete();
            $table->string('resolution_mode', 30)->nullable(); // selected | use_both | custom
            $table->json('custom_value')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fact_conflicts');
    }
};
