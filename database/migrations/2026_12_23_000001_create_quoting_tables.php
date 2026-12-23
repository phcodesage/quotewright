<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('trade');
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('timezone')->default('Australia/Sydney');
            $table->unsignedInteger('gst_basis_points')->default(1000);
            $table->unsignedInteger('last_quote_number')->default(1000);
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('business_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('street')->nullable();
            $table->string('suburb')->nullable();
            $table->timestamps();
        });

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('details')->nullable();
            $table->string('source', 20);
            $table->string('status', 20)->default('new');
            $table->timestamps();
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('number');
            $table->string('title');
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('draft');
            $table->date('valid_until');
            // Money is whole cents. No floats in the database.
            $table->unsignedBigInteger('subtotal_cents')->default(0);
            $table->unsignedBigInteger('gst_cents')->default(0);
            $table->unsignedBigInteger('total_cents')->default(0);
            $table->string('public_token', 40)->unique();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->string('decided_by')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'number']);
        });

        Schema::create('quote_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('description');
            // Hundredths of a unit, so 1.5 hours is 150.
            $table->unsignedInteger('quantity_hundredths');
            $table->string('unit', 20);
            $table->unsignedInteger('unit_price_cents');
            $table->boolean('is_optional')->default(false);
            $table->boolean('is_selected')->default(true);
        });

        // "jobs" is Laravel's queue table, so the trade's jobs live here.
        Schema::create('site_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quote_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('status', 20)->default('to_book');
            $table->dateTime('starts_at')->nullable();
            $table->string('crew')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_jobs');
        Schema::dropIfExists('quote_lines');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('enquiries');
        Schema::dropIfExists('customers');
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('business_id'));
        Schema::dropIfExists('businesses');
    }
};
