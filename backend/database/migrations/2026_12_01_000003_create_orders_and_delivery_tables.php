<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('seq');
            $t->string('reference');
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('customer_name');
            $t->string('customer_phone', 32);
            $t->string('channel')->default('manual')->index(); // manual|whatsapp|facebook|instagram|tiktok|form|api
            $t->unsignedBigInteger('subtotal')->default(0);
            $t->unsignedBigInteger('delivery_fee')->default(0);
            $t->unsignedBigInteger('total')->default(0);
            $t->unsignedBigInteger('amount_due')->default(0);
            $t->string('address')->nullable();
            $t->string('district')->nullable();
            $t->string('landmark')->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->boolean('gps_consent')->default(false);
            $t->dateTime('desired_delivery_at')->nullable();
            $t->string('availability')->nullable(); // morning|afternoon|evening|other
            $t->string('confirmation_status')->default('pending')->index();
            $t->string('delivery_status')->default('not_prepared')->index();
            $t->foreignId('courier_id')->nullable()->constrained()->nullOnDelete();
            $t->string('risk_level')->default('low');
            $t->json('risk_reasons')->nullable();
            $t->unsignedSmallInteger('change_count')->default(0);
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['business_id', 'seq']);
            $t->index(['business_id', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('unit_price');
            $t->unsignedBigInteger('line_total');
            $t->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('type'); // confirmation|delivery|edit
            $t->string('from_status')->nullable();
            $t->string('to_status')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('delivery_addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('address')->nullable();
            $t->string('district')->nullable();
            $t->string('landmark')->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->boolean('gps_consent')->default(false);
            $t->timestamps();
        });

        Schema::create('deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('courier_id')->constrained()->cascadeOnDelete();
            $t->string('status')->default('assigned')->index(); // assigned|out_for_delivery|delivered|failed|returned
            $t->string('otp_hash')->nullable();
            $t->dateTime('otp_expires_at')->nullable();
            $t->unsignedTinyInteger('otp_attempts')->default(0);
            $t->dateTime('delivered_at')->nullable();
            $t->string('failure_reason')->nullable(); // absent|bad_address|refused|other
            $t->text('comment')->nullable();
            $t->string('proof_photo_path')->nullable();
            $t->boolean('photo_consent')->default(false);
            $t->string('confirmed_by')->nullable(); // otp|vendor
            $t->timestamps();
            $t->index(['business_id', 'courier_id', 'status']);
        });

        Schema::create('delivery_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $t->string('type');
            $t->text('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['delivery_events', 'deliveries', 'delivery_addresses', 'order_status_histories', 'order_items', 'orders'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};
