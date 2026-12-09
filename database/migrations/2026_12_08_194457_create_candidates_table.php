<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->string('chairman_name');
            $table->string('vice_name');
            $table->string('photo_path')->nullable();
            $table->text('vision');
            $table->text('mission');
            $table->timestamps();

            $table->unique(['election_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
