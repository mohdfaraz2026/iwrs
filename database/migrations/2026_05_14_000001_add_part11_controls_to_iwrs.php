<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'iwrs';

    public function up(): void
    {
        Schema::connection('edc')->table('users', function (Blueprint $table) {
            if (! Schema::connection('edc')->hasColumn('users', 'failed_login_attempts')) {
                $table->unsignedSmallInteger('failed_login_attempts')->default(0)->after('login_count');
            }

            if (! Schema::connection('edc')->hasColumn('users', 'locked_until')) {
                $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            }

            if (! Schema::connection('edc')->hasColumn('users', 'password_changed_at')) {
                $table->timestamp('password_changed_at')->nullable()->after('locked_until');
            }
        });

        Schema::connection($this->connection)->table('iwrs_audit_trails', function (Blueprint $table) {
            if (! Schema::connection($this->connection)->hasColumn('iwrs_audit_trails', 'previous_hash')) {
                $table->string('previous_hash', 128)->nullable()->after('signature_meaning');
            }
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('iwrs_audit_trails', function (Blueprint $table) {
            if (Schema::connection($this->connection)->hasColumn('iwrs_audit_trails', 'previous_hash')) {
                $table->dropColumn('previous_hash');
            }
        });
    }
};
