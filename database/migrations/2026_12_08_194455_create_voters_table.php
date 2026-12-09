<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->string('nisn', 20);
            $table->string('name');
            $table->string('token', 10)->nullable()->index();
            $table->boolean('has_voted')->default(false);
            $table->timestamp('voted_at')->nullable();
            $table->timestamps();

            $table->unique(['election_id', 'nisn']);
            $table->index(['election_id', 'classroom_id', 'has_voted']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voters');
    }
};
