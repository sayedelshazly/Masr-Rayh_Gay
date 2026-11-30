<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Postgres does not index foreign keys on its own. These cover the hot
     * lookups once bookings and requests pile up: seat counting per
     * departure, "my bookings" by email/user, admin lists by date.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['departure_id', 'status'], 'bookings_departure_status_idx');
            $table->index('tour_id', 'bookings_tour_idx');
            $table->index('user_id', 'bookings_user_idx');
            $table->index('customer_email', 'bookings_email_idx');
            $table->index('travel_date', 'bookings_travel_date_idx');
            $table->index('created_at', 'bookings_created_idx');
        });

        Schema::table('tour_departures', function (Blueprint $table) {
            $table->index(['is_active', 'date'], 'departures_active_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_departure_status_idx');
            $table->dropIndex('bookings_tour_idx');
            $table->dropIndex('bookings_user_idx');
            $table->dropIndex('bookings_email_idx');
            $table->dropIndex('bookings_travel_date_idx');
            $table->dropIndex('bookings_created_idx');
        });

        Schema::table('tour_departures', function (Blueprint $table) {
            $table->dropIndex('departures_active_date_idx');
        });
    }
};
