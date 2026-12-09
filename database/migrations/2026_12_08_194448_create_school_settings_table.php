<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->enum('level', ['SD', 'SMP', 'SMA', 'SMK'])->default('SMP');
            $table->string('logo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('principal_name');
            $table->string('principal_nip', 50)->nullable();
            $table->string('advisor_name');
            $table->string('advisor_nip', 50)->nullable();
            $table->string('committee_chair_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_settings');
    }
};
