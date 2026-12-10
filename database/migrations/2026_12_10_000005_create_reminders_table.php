<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('belonging_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('schedule', 100);
            $table->boolean('notify_household')->default(true);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->index(['user_id', 'enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
