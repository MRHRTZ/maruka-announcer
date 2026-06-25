<?php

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
        // 1. Stations Table
        Schema::create('stations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('license_status')->default('ACTIVE'); // ACTIVE, EXPIRED, SUSPENDED
            $table->string('subscription_plan')->default('MONTHLY'); // MONTHLY, QUARTERLY, HALF_YEAR, YEARLY, PERMANENT
            $table->dateTime('license_expired_at')->nullable();
            $table->timestamps();
        });

        // 2. Station Locations Table
        Schema::create('station_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->integer('radius_meter')->default(500);
            $table->timestamps();
        });

        // 3. Station Subscriptions Table
        Schema::create('station_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->string('plan');
            $table->dateTime('start_date');
            $table->dateTime('end_date')->nullable();
            $table->decimal('price_paid', 15, 2)->default(0);
            $table->string('status')->default('ACTIVE'); // ACTIVE, EXPIRED, INACTIVE
            $table->timestamps();
        });

        // 4. Invoices Table
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->string('plan');
            $table->decimal('amount', 15, 2);
            $table->string('status')->default('PENDING'); // PENDING, PAID, EXPIRED, FAILED
            $table->dateTime('due_date');
            $table->string('xendit_invoice_id')->nullable();
            $table->text('payment_url')->nullable();
            $table->timestamps();
        });

        // 5. Invoice Payments Table
        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('payment_method');
            $table->dateTime('paid_at');
            $table->text('raw_xendit_response')->nullable();
            $table->timestamps();
        });

        // 6. Notifications Table
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->nullable()->constrained('stations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('category'); // Invoice, License, Playlist, System, Bug Report
            $table->string('title');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        // 7. Bug Reports Table
        Schema::create('bug_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->nullable()->constrained('stations')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('priority')->default('MEDIUM'); // LOW, MEDIUM, HIGH, CRITICAL
            $table->string('screenshot_path')->nullable();
            $table->string('status')->default('OPEN'); // OPEN, IN_PROGRESS, RESOLVED, CLOSED
            $table->timestamps();
        });

        // 8. Audit Logs Table
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->nullable()->constrained('stations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('action'); // Login, Logout, Audio Play, Playlist Changes, Queue Changes, User Changes, Station Changes, Invoice Actions, Settings Changes
            $table->text('description');
            $table->string('ip_address')->nullable();
            $table->timestamps();
        });

        // 9. Station Settings Table
        Schema::create('station_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['station_id', 'key']);
        });

        // 10. Google Accounts Table
        Schema::create('google_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('google_id');
            $table->string('email');
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->dateTime('token_expires_at')->nullable();
            $table->timestamps();
        });

        // 11. YouTube Playlists Table
        Schema::create('youtube_playlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('google_account_id')->constrained('google_accounts')->cascadeOnDelete();
            $table->string('youtube_playlist_id');
            $table->string('title');
            $table->text('thumbnail_url')->nullable();
            $table->string('sync_status')->default('pending');
            $table->timestamps();
        });

        // 12. Add station_id to existing tables
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('station_id')->nullable()->constrained('stations')->nullOnDelete();
        });

        Schema::table('playlists', function (Blueprint $table) {
            $table->foreignId('station_id')->nullable()->constrained('stations')->cascadeOnDelete();
        });

        Schema::table('queues', function (Blueprint $table) {
            $table->foreignId('station_id')->nullable()->constrained('stations')->cascadeOnDelete();
        });

        Schema::table('queue_items', function (Blueprint $table) {
            $table->foreignId('station_id')->nullable()->constrained('stations')->cascadeOnDelete();
        });

        Schema::table('soundboards', function (Blueprint $table) {
            $table->foreignId('station_id')->nullable()->constrained('stations')->cascadeOnDelete();
        });

        Schema::table('audio_histories', function (Blueprint $table) {
            $table->foreignId('station_id')->nullable()->constrained('stations')->cascadeOnDelete();
        });

        Schema::table('announcer_audios', function (Blueprint $table) {
            $table->foreignId('station_id')->nullable()->constrained('stations')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcer_audios', function (Blueprint $table) {
            $table->dropForeign(['station_id']);
            $table->dropColumn('station_id');
        });

        Schema::table('audio_histories', function (Blueprint $table) {
            $table->dropForeign(['station_id']);
            $table->dropColumn('station_id');
        });

        Schema::table('soundboards', function (Blueprint $table) {
            $table->dropForeign(['station_id']);
            $table->dropColumn('station_id');
        });

        Schema::table('queue_items', function (Blueprint $table) {
            $table->dropForeign(['station_id']);
            $table->dropColumn('station_id');
        });

        Schema::table('queues', function (Blueprint $table) {
            $table->dropForeign(['station_id']);
            $table->dropColumn('station_id');
        });

        Schema::table('playlists', function (Blueprint $table) {
            $table->dropForeign(['station_id']);
            $table->dropColumn('station_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['station_id']);
            $table->dropColumn('station_id');
        });

        Schema::dropIfExists('youtube_playlists');
        Schema::dropIfExists('google_accounts');
        Schema::dropIfExists('station_settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('bug_reports');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('station_subscriptions');
        Schema::dropIfExists('station_locations');
        Schema::dropIfExists('stations');
    }
};
