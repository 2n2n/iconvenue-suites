<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Past-event entries and their admin approval. Additive: existing bookings get
 * is_past_entry = false and NULL approval columns, which the code reads as a normal booking.
 *
 * @see docs/decisions/2026-12-07-encode-past-events.md
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->boolean('is_past_entry')->default(false)->after('status');
            $table->string('approval_status', 20)->nullable()->after('is_past_entry');
            $table->foreignId('approved_by')->nullable()->after('approval_status')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('rejection_reason')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['is_past_entry', 'approval_status', 'approved_by', 'approved_at', 'rejection_reason']);
        });
    }
};
