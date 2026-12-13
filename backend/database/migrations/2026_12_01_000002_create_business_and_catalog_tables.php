<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('name');
            $t->unsignedBigInteger('price_xof')->default(0);
            $t->unsignedInteger('max_orders_per_month')->nullable();
            $t->json('features')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $t->string('phone')->nullable();
            $t->string('address')->nullable();
            $t->string('country', 2)->default('TG');
            $t->string('currency', 3)->default('XOF');
            $t->string('timezone')->default('Africa/Lome');
            $t->string('status')->default('active')->index(); // active|suspended
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('business_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role')->default('manager'); // owner|manager
            $t->json('permissions')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['business_id', 'user_id']);
        });

        Schema::create('business_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('key');
            $t->json('value')->nullable();
            $t->timestamps();
            $t->unique(['business_id', 'key']);
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone', 32);
            $t->string('address')->nullable();
            $t->string('district')->nullable();
            $t->string('landmark')->nullable();
            $t->text('notes')->nullable();
            $t->timestamp('last_order_at')->nullable();
            $t->timestamps();
            $t->unique(['business_id', 'phone']);
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('sku')->nullable();
            $t->text('description')->nullable();
            $t->string('image_path')->nullable();
            $t->unsignedBigInteger('price');
            $t->integer('stock')->nullable();
            $t->boolean('is_available')->default(true);
            $t->timestamps();
            $t->unique(['business_id', 'sku']);
        });

        Schema::create('couriers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone', 32)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique('user_id');
        });
    }

    public function down(): void
    {
        foreach (['couriers', 'products', 'customers', 'business_settings', 'business_members', 'businesses', 'subscription_plans'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};
