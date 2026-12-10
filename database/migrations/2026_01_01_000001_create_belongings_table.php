<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('belongings', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('category')->default('Other'); $table->string('icon', 16)->default('📦');
            $table->string('location')->nullable(); $table->string('status', 16)->default('present')->index(); $table->timestamps();
        });
        Schema::create('activities', function (Blueprint $table) {
            $table->id(); $table->string('message'); $table->text('detail')->nullable(); $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id(); $table->string('key')->unique(); $table->text('value'); $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings'); Schema::dropIfExists('activities'); Schema::dropIfExists('belongings');
    }
};
