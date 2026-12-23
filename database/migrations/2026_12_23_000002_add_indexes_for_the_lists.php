<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * foreignId()->constrained() adds the rule but not an index on SQLite or
 * Postgres, so these lists were reading whole tables.
 */
return new class extends Migration
{
    private const INDEXES = [
        'customers' => [['business_id', 'name']],
        'enquiries' => [['business_id', 'status'], ['customer_id']],
        'quotes' => [['business_id', 'customer_id', 'status'], ['business_id', 'status', 'valid_until'], ['customer_id']],
        'quote_lines' => [['quote_id', 'position']],
        'site_jobs' => [['business_id', 'status'], ['business_id', 'starts_at'], ['customer_id']],
        'users' => [['business_id']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $table) use ($indexes) {
                array_map($table->index(...), $indexes);
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $table) use ($indexes) {
                array_map($table->dropIndex(...), $indexes);
            });
        }
    }
};
