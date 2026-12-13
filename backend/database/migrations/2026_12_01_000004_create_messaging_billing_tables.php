<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('social_channels', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->string('name');
            $t->boolean('supports_messaging')->default(false); // true seulement si un connecteur réel existe
            $t->timestamps();
        });

        Schema::create('channel_connections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('social_channel_id')->constrained()->cascadeOnDelete();
            $t->string('status')->default('simulation'); // simulation|connected|disconnected
            $t->string('phone_number_id')->nullable()->unique();
            $t->string('waba_id')->nullable();
            $t->text('access_token')->nullable(); // chiffré (cast encrypted)
            $t->json('settings')->nullable();
            $t->timestamps();
            $t->unique(['business_id', 'social_channel_id']);
        });

        Schema::create('automation_scenarios', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('key');
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->json('config')->nullable(); // reminder_delay_minutes, max_reminders
            $t->timestamps();
            $t->unique(['business_id', 'key']);
        });

        Schema::create('automation_steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('scenario_id')->constrained('automation_scenarios')->cascadeOnDelete();
            $t->unsignedSmallInteger('position');
            $t->string('key'); // confirm|district|landmark|availability|done
            $t->text('template');
            $t->json('options')->nullable();
            $t->timestamps();
            $t->unique(['scenario_id', 'key']);
        });

        Schema::create('conversations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('channel')->default('whatsapp');
            $t->string('contact_phone', 32);
            $t->string('status')->default('open');
            $t->dateTime('last_message_at')->nullable();
            $t->timestamps();
            $t->index(['business_id', 'contact_phone']);
        });

        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->string('direction'); // in|out
            $t->text('body');
            $t->string('status')->default('queued'); // queued|sent|delivered|read|failed|simulated|received
            $t->string('external_id')->nullable()->unique();
            $t->text('error')->nullable();
            $t->boolean('simulated')->default(false);
            $t->string('step_key')->nullable();
            $t->dateTime('sent_at')->nullable();
            $t->timestamps();
        });

        Schema::create('confirmation_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->string('step')->default('confirm');
            $t->string('status')->default('active')->index(); // active|completed|cancelled|expired|manual
            $t->unsignedTinyInteger('reminders_sent')->default(0);
            $t->dateTime('next_reminder_at')->nullable();
            $t->string('last_step_sent')->nullable();
            $t->dateTime('completed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('webhook_events', function (Blueprint $t) {
            $t->id();
            $t->string('provider');
            $t->foreignId('business_id')->nullable()->constrained()->nullOnDelete();
            $t->string('event_hash', 64)->unique();
            $t->boolean('signature_valid')->default(false);
            $t->json('payload');
            $t->dateTime('processed_at')->nullable();
            $t->text('error')->nullable();
            $t->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $t->string('status')->default('active')->index(); // active|expired|cancelled|pending
            $t->dateTime('starts_at');
            $t->dateTime('ends_at')->nullable();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $t->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('amount');
            $t->string('currency', 3)->default('XOF');
            $t->string('provider'); // flooz|tmoney|manual
            $t->string('provider_ref')->nullable();
            $t->string('status')->default('pending')->index(); // pending|paid|failed|expired|refunded
            $t->dateTime('paid_at')->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('type');
            $t->string('title');
            $t->text('body')->nullable();
            $t->dateTime('read_at')->nullable();
            $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action')->index();
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('ip', 45)->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'notifications', 'payments', 'subscriptions', 'webhook_events', 'confirmation_sessions', 'messages', 'conversations', 'automation_steps', 'automation_scenarios', 'channel_connections', 'social_channels'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};
