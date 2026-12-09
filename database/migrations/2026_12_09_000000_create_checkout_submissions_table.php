<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Persist opt-in checkout replay receipts independently of browser session writes. @since 1.5.0 */
return new class extends Migration {
    /** Create the unique reservation before keyed checkout traffic is enabled. @since 1.5.0 */
    public function up(): void
    {
        if (Schema::hasTable('s_checkout_submissions')) { return; }
        Schema::create('s_checkout_submissions', static function (Blueprint $table): void {
            $table->char('id', 64)->primary();
            $table->char('request_hash', 64);
            $table->string('kind', 16);
            $table->string('state', 16);
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->longText('result')->nullable();
            $table->timestamps();
        });
    }

    /** Remove receipts only after keyed traffic is stopped; old keys lose replay protection. @since 1.5.0 */
    public function down(): void { Schema::dropIfExists('s_checkout_submissions'); }
};
