<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('event');
            $table->unsignedInteger('aggregate_id');
            $table->timestamp('created_at');
            $table->index(['created_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_outbox');
    }
};
