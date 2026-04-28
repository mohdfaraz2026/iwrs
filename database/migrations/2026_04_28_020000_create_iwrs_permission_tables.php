<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'iwrs';

    public function up(): void
    {
        Schema::connection('iwrs')->create('iwrs_role_permission_defaults', function (Blueprint $table) {
            $table->id();
            $table->string('role', 50)->unique();
            $table->json('permissions');
            $table->timestamps();
        });

        Schema::connection('iwrs')->create('iwrs_user_permissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->json('permissions');
            $table->unsignedBigInteger('updated_by_user_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('iwrs')->dropIfExists('iwrs_user_permissions');
        Schema::connection('iwrs')->dropIfExists('iwrs_role_permission_defaults');
    }
};
