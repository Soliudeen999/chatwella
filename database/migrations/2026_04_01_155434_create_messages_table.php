<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->belongsToBusiness();

            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->string('platform_mid', 700)->nullable();
            $table->string('parent_id', 700)->nullable();
            $table->longText('message')->nullable();
            $table->string('sender_id');
            $table->boolean('starred')->default(false);
            $table->json('attachments')->nullable();
            $table->boolean('is_read')->default(false);
            $table->boolean('is_unsupported')->default(false);
            $table->timestamps();

            $table->index(['ticket_id', 'created_at']);
            $table->index(['sender_id']);
            $table->index(['platform_mid']);
            $table->index(['is_read', 'starred']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
