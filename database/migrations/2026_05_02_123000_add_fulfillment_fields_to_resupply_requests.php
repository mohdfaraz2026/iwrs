<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('iwrs')->table('resupply_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('fulfillment_shipment_id')->nullable()->after('approved_at');
            $table->unsignedBigInteger('fulfilled_by_user_id')->nullable()->after('fulfillment_shipment_id');
            $table->timestamp('fulfilled_at')->nullable()->after('fulfilled_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::connection('iwrs')->table('resupply_requests', function (Blueprint $table) {
            $table->dropColumn([
                'fulfillment_shipment_id',
                'fulfilled_by_user_id',
                'fulfilled_at',
            ]);
        });
    }
};
