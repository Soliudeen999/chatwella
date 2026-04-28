<?php

declare(strict_types=1);

use App\Enums\Ticket\TicketStatus;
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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->belongsToBusiness();

            // Assigned staff/admin owner (nullable until first reply assigns ownership).
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('social_id')->constrained('socials')->cascadeOnDelete();
            $table->string('platform')->nullable();
            $table->text('page_id');

            $table->text('sender_social_id');
            $table->text('sender_name')->nullable();
            $table->text('sender_profile_photo')->nullable();

            $table->string('status')->default(TicketStatus::New->value);
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['social_id', 'platform']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
