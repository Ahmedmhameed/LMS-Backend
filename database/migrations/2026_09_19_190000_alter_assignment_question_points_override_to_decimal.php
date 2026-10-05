<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignment_question', function (Blueprint $table) {
            $table->decimal('points_override', 5, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('assignment_question', function (Blueprint $table) {
            $table->integer('points_override')->nullable()->change();
        });
    }
};
