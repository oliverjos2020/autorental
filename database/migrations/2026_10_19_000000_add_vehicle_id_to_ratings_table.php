<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVehicleIdToRatingsTable extends Migration
{
    /**
     * Ratings are now given to a vehicle. user_id becomes the person who left the rating.
     * Rows created before this change have no vehicle and are ignored by the vehicle endpoints.
     */
    public function up()
    {
        Schema::table('ratings', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->after('user_id')->constrained()->cascadeOnDelete();
            $table->index(['vehicle_id', 'user_id']);
        });
    }

    public function down()
    {
        Schema::table('ratings', function (Blueprint $table) {
            $table->dropIndex(['vehicle_id', 'user_id']);
            $table->dropConstrainedForeignId('vehicle_id');
        });
    }
}
