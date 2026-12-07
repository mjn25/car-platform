<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module M §5 — the package/payment structure. The doc says the tables are
 * built NOW even while payments stay off (`payments.enabled=false`); the
 * order/payments/entitlements flows light up in the payments slice.
 * Money is ONLY unsignedBigInteger toman — no card number or CVV column
 * anywhere; payments and credit_ledger are append-only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('family', 16);                       // ad_pack|subscription
            $table->string('code', 48)->unique();
            $table->string('name_fa', 100);
            $table->unsignedInteger('duration_days')->nullable(); // subscriptions only
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
        });

        Schema::create('plan_features', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('plan_id')->index();
            $table->string('feature_key', 48);
            $table->json('value');                              // {"days":30}, {"count":100}, ...
            $table->unique(['plan_id', 'feature_key']);
        });

        Schema::create('brand_tiers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 24)->unique();               // tier_1|tier_2|tier_3
            $table->string('name_fa', 60);
        });

        Schema::create('brand_tier_map', function (Blueprint $table): void {
            $table->unsignedBigInteger('brand_id')->primary(); // brand lives in D; M keeps only the map
            $table->unsignedBigInteger('tier_id');
        });

        Schema::create('plan_prices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('tier_id')->nullable();  // null for subscriptions
            $table->unsignedBigInteger('amount_toman');
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->unique(['plan_id', 'tier_id', 'valid_from']);
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('plan_id');
            $table->string('status', 16);                       // active|grace|ended|cancelled
            $table->dateTime('starts_at', 6);
            $table->dateTime('ends_at', 6)->nullable();
            $table->unsignedBigInteger('source_order_id')->nullable();
            $table->index(['user_id', 'status']);
        });

        Schema::create('credit_ledger', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('kind', 16)->default('bump');
            $table->integer('delta');
            $table->integer('balance_after');
            $table->string('reason', 24);                       // plan_monthly|purchase|use|expire|admin
            $table->string('ref_type', 32)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->dateTime('created_at', 6);
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('status', 20);                       // created|pending_payment|paid|failed|expired|cancelled|refunded
            $table->unsignedBigInteger('total_toman');
            $table->unsignedInteger('vat_toman')->default(0);
            $table->string('currency', 8)->default('IRT');
            $table->string('idempotency_key', 64)->unique();
            $table->dateTime('created_at', 6);
            $table->dateTime('paid_at', 6)->nullable();
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id')->index();
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('ad_id')->nullable();    // null for subscriptions
            $table->unsignedBigInteger('tier_id')->nullable();
            $table->unsignedBigInteger('unit_price_toman');
            $table->unsignedInteger('quantity')->default(1);
            $table->json('features_snapshot');                  // copied at order creation (M-T01)
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id')->index();
            $table->string('gateway', 24);
            $table->string('authority', 96)->unique();
            $table->unsignedBigInteger('amount_toman');
            $table->string('status', 16);                       // initiated|verified|failed|reversed
            $table->text('raw_response')->nullable();           // NEVER card data (M-T10)
            $table->dateTime('verified_at', 6)->nullable();
            $table->dateTime('created_at', 6);
        });

        Schema::create('ad_entitlements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('ad_id')->index();
            $table->string('kind', 24);                         // green_badge|auto_bump|related|pin|sms_notify
            $table->json('params')->nullable();
            $table->dateTime('starts_at', 6)->nullable();
            $table->dateTime('ends_at', 6)->nullable();
            $table->string('status', 16);                       // scheduled|active|paused|ended
            $table->unsignedBigInteger('source_order_id')->nullable();
            $table->unsignedBigInteger('granted_by_admin_id')->nullable();
            $table->index(['ad_id', 'kind', 'status']);
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->unsignedBigInteger('order_id')->primary();
            $table->unsignedBigInteger('number')->unique();     // sequential
            $table->dateTime('issued_at', 6);
            $table->string('pdf_path', 255)->nullable();
        });
    }

    public function down(): void
    {
        foreach (['invoices', 'ad_entitlements', 'payments', 'order_items', 'orders', 'credit_ledger', 'subscriptions', 'plan_prices', 'brand_tier_map', 'brand_tiers', 'plan_features', 'plans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
