<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voters', function (Blueprint $table): void {
            $table->enum('gender', ['L', 'P'])->nullable()->after('name')->index();
        });
    }

    public function down(): void
    {
        Schema::table('voters', function (Blueprint $table): void {
            $table->dropIndex(['gender']);
            $table->dropColumn('gender');
        });
    }
};
