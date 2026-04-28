<?php

declare(strict_types=1);

use App\Enums\Invite\InviteStatus;
use App\Enums\User\UserRole;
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
        Schema::create('invites', function (Blueprint $table) {
            $table->id();
            $table->belongsToBusiness();
            $table->string('email')->unique();
            $table->string('token')->unique();
            $table->string('role')->default(UserRole::STAFF->value);
            $table->string('status')->default(InviteStatus::PENDING->value); // pending, accepted, declined
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decline_reason')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invites');
    }
};
