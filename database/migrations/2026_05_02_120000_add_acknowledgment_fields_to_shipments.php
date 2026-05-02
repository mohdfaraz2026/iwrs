<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('iwrs')->table('shipments', function (Blueprint $table) {
            $table->timestamp('acknowledged_at')->nullable()->after('received_at');
            $table->unsignedBigInteger('acknowledged_by_user_id')->nullable()->after('received_by_user_id');
            $table->text('acknowledgment_notes')->nullable()->after('acknowledged_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::connection('iwrs')->table('shipments', function (Blueprint $table) {
            $table->dropColumn([
                'acknowledged_at',
                'acknowledged_by_user_id',
                'acknowledgment_notes',
            ]);
        });
    }
};
