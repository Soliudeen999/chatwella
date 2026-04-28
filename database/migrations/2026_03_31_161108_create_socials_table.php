<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('socials', function (Blueprint $table) {
            $table->id();
            $table->belongsToBusiness();
            $table->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete();

            /**
             * Self-referencing parent/child relationship.
             *
             * Facebook: parent row = FB user account (type=account), child rows = FB pages (type=page).
             * Instagram: single row with type=account (no sub-pages; IG Business account is the page itself).
             * TikTok: single row with type=account.
             * WhatsApp: single row with type=account.
             */
            $table->foreignId('parent_id')->nullable()->constrained('socials')->nullOnDelete();

            $table->string('platform'); // facebook | instagram | tiktok | whatsapp
            $table->string('type')->default('account'); // account | page

            // The platform's own unique ID (FB page ID, IG user_id, TikTok open_id, WA phone number ID)
            $table->string('platform_id')->nullable();

            // Linked cross-platform ID (e.g. FB page's linked IG business account ID, WA WABA ID)
            $table->string('foreign_platform_id')->nullable();

            $table->string('name')->nullable();
            $table->string('username')->nullable();
            $table->longText('profile_picture')->nullable();
            $table->string('category')->nullable(); // FB page category

            // Tokens are encrypted at the model level
            $table->longText('access_token')->nullable();
            $table->longText('refresh_token')->nullable();
            $table->longText('oauth_token_secret')->nullable(); // for OAuth 1.0a platforms

            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('refresh_token_expires_at')->nullable();

            $table->boolean('token_valid')->default(true);

            // For platforms that support page selection (Facebook), marks the chosen page
            $table->boolean('selected')->default(false);

            // Extra platform-specific payload (granted scopes, webhook sub status, WABA ID, etc.)
            $table->json('metadata')->nullable();

            $table->string('status')->default('active'); // active | disabled | suspended

            $table->timestamps();
            $table->softDeletes();

            $table->index(['connected_by', 'platform']);
            $table->index(['platform', 'platform_id']);
            $table->index('parent_id');
            $table->index('token_expires_at');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('socials');
    }
};
