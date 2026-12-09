<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('key', 64)->index();
            $table->json('value')->nullable();
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $table->text('source_excerpt')->nullable();
            $table->string('confidence', 20)->default('medium'); // high | medium | low
            $table->string('status', 30)->default('extracted')->index(); // extracted | confirmed | rejected | user_provided | conflicting
            $table->timestamps();

            $table->index(['business_id', 'key', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facts');
    }
};
