<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'iwrs';

    public function up(): void
    {
        $schema = Schema::connection($this->connection);

        $schema->table('randomization_arms', function (Blueprint $table) {
            if (! Schema::connection($this->connection)->hasColumn('randomization_arms', 'blinded_label')) {
                $table->string('blinded_label')->nullable()->after('code');
            }

            if (! Schema::connection($this->connection)->hasColumn('randomization_arms', 'description')) {
                $table->text('description')->nullable()->after('ratio');
            }
        });

        $schema->table('randomizations', function (Blueprint $table) {
            if (! Schema::connection($this->connection)->hasColumn('randomizations', 'scheme_id')) {
                $table->unsignedBigInteger('scheme_id')->nullable()->after('edc_subject_id');
            }

            if (! Schema::connection($this->connection)->hasColumn('randomizations', 'stratum_id')) {
                $table->unsignedBigInteger('stratum_id')->nullable()->after('scheme_id');
            }

            if (! Schema::connection($this->connection)->hasColumn('randomizations', 'list_entry_id')) {
                $table->unsignedBigInteger('list_entry_id')->nullable()->after('stratum_id');
            }

            if (! Schema::connection($this->connection)->hasColumn('randomizations', 'stratification_values')) {
                $table->json('stratification_values')->nullable()->after('randomization_number');
            }

            if (! Schema::connection($this->connection)->hasColumn('randomizations', 'performed_by_user_id')) {
                $table->unsignedBigInteger('performed_by_user_id')->nullable()->after('dispensed_at');
            }

            if (! Schema::connection($this->connection)->hasColumn('randomizations', 'source_system')) {
                $table->string('source_system', 50)->default('edc')->after('performed_by_user_id');
            }

        });

        $schema->create('iwrs_study_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('study_id')->unique();
            $table->boolean('is_blinded')->default(true);
            $table->string('randomization_number_prefix', 25)->default('R');
            $table->unsignedInteger('randomization_number_next')->default(1);
            $table->string('kit_number_prefix', 25)->nullable();
            $table->json('settings')->nullable();
            $table->string('status', 30)->default('draft');
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->unsignedBigInteger('approved_by_user_id')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        $schema->create('randomization_schemes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('study_id');
            $table->string('name');
            $table->string('method', 50)->default('block');
            $table->json('block_sizes')->nullable();
            $table->json('stratification_factors')->nullable();
            $table->string('allocation_mode', 50)->default('pre_generated_list');
            $table->boolean('is_blinded')->default(true);
            $table->string('seed_hash')->nullable();
            $table->string('status', 30)->default('draft');
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->unsignedBigInteger('approved_by_user_id')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['study_id', 'status']);
        });

        $schema->create('randomization_strata', function (Blueprint $table) {
            $table->id();
            $table->foreignId('randomization_scheme_id')->constrained('randomization_schemes')->cascadeOnDelete();
            $table->string('stratum_key');
            $table->json('factors');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['randomization_scheme_id', 'stratum_key'], 'randomization_strata_scheme_key_unique');
        });

        $schema->create('randomization_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('randomization_stratum_id')->constrained('randomization_strata')->cascadeOnDelete();
            $table->unsignedInteger('block_number');
            $table->unsignedSmallInteger('block_size');
            $table->string('status', 30)->default('open');
            $table->timestamps();

            $table->unique(['randomization_stratum_id', 'block_number'], 'randomization_blocks_stratum_number_unique');
        });

        $schema->create('randomization_list_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('randomization_block_id')->constrained('randomization_blocks')->cascadeOnDelete();
            $table->foreignId('randomization_arm_id')->constrained('randomization_arms')->restrictOnDelete();
            $table->unsignedInteger('sequence_number');
            $table->string('assignment_code')->nullable();
            $table->boolean('is_allocated')->default(false);
            $table->unsignedBigInteger('allocated_randomization_id')->nullable();
            $table->timestamp('allocated_at')->nullable();
            $table->timestamps();

            $table->unique(['randomization_block_id', 'sequence_number'], 'randomization_entries_block_sequence_unique');
            $table->index(['randomization_arm_id', 'is_allocated'], 'rand_entries_arm_alloc_idx');
        });

        $schema->create('drug_kits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('study_id');
            $table->foreignId('randomization_arm_id')->nullable()->constrained('randomization_arms')->nullOnDelete();
            $table->string('kit_number')->unique();
            $table->string('kit_type', 50)->default('treatment');
            $table->string('blinded_label')->nullable();
            $table->string('lot_number')->nullable();
            $table->string('batch_number')->nullable();
            $table->date('manufactured_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('status', 40)->default('available');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['study_id', 'status']);
            $table->index(['study_id', 'randomization_arm_id']);
        });

        $schema->create('kit_inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drug_kit_id')->constrained('drug_kits')->cascadeOnDelete();
            $table->unsignedBigInteger('study_id');
            $table->unsignedBigInteger('site_id')->nullable();
            $table->string('location_type', 40)->default('depot');
            $table->string('location_name')->nullable();
            $table->string('status', 40)->default('available');
            $table->timestamp('received_at')->nullable();
            $table->timestamp('quarantined_at')->nullable();
            $table->text('quarantine_reason')->nullable();
            $table->timestamps();

            $table->unique('drug_kit_id');
            $table->index(['study_id', 'site_id', 'status']);
        });

        $schema->create('shipments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('study_id');
            $table->unsignedBigInteger('site_id')->nullable();
            $table->string('shipment_number')->unique();
            $table->string('from_location')->nullable();
            $table->string('to_location')->nullable();
            $table->string('carrier')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('status', 40)->default('draft');
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->unsignedBigInteger('received_by_user_id')->nullable();
            $table->timestamps();

            $table->index(['study_id', 'site_id', 'status']);
        });

        $schema->create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('drug_kit_id')->constrained('drug_kits')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['shipment_id', 'drug_kit_id']);
        });

        $schema->create('resupply_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('study_id');
            $table->unsignedBigInteger('site_id');
            $table->string('request_number')->unique();
            $table->string('trigger_type', 40)->default('manual');
            $table->unsignedInteger('requested_quantity');
            $table->unsignedInteger('approved_quantity')->nullable();
            $table->string('status', 40)->default('pending');
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('requested_by_user_id')->nullable();
            $table->unsignedBigInteger('approved_by_user_id')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['study_id', 'site_id', 'status']);
        });

        $schema->create('kit_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('study_id');
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('visit_id')->nullable();
            $table->foreignId('randomization_id')->nullable()->constrained('randomizations')->nullOnDelete();
            $table->foreignId('drug_kit_id')->constrained('drug_kits')->restrictOnDelete();
            $table->string('assignment_number')->unique();
            $table->string('assignment_type', 40)->default('dispensation');
            $table->string('status', 40)->default('assigned');
            $table->timestamp('assigned_at');
            $table->unsignedBigInteger('assigned_by_user_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['study_id', 'site_id', 'subject_id']);
            $table->index(['drug_kit_id', 'status']);
        });

        $schema->create('kit_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kit_assignment_id')->constrained('kit_assignments')->cascadeOnDelete();
            $table->foreignId('drug_kit_id')->constrained('drug_kits')->restrictOnDelete();
            $table->string('return_number')->unique();
            $table->timestamp('returned_at');
            $table->string('condition', 50)->nullable();
            $table->unsignedInteger('quantity_returned')->nullable();
            $table->text('accountability_notes')->nullable();
            $table->unsignedBigInteger('received_by_user_id')->nullable();
            $table->timestamps();
        });

        $schema->create('replacement_kit_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kit_assignment_id')->constrained('kit_assignments')->cascadeOnDelete();
            $table->foreignId('replacement_drug_kit_id')->nullable()->constrained('drug_kits')->nullOnDelete();
            $table->string('status', 40)->default('pending');
            $table->text('reason');
            $table->unsignedBigInteger('requested_by_user_id')->nullable();
            $table->unsignedBigInteger('approved_by_user_id')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        $schema->create('unblinding_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('study_id');
            $table->unsignedBigInteger('site_id')->nullable();
            $table->unsignedBigInteger('subject_id');
            $table->foreignId('randomization_id')->nullable()->constrained('randomizations')->nullOnDelete();
            $table->foreignId('randomization_arm_id')->nullable()->constrained('randomization_arms')->nullOnDelete();
            $table->string('event_number')->unique();
            $table->string('requested_role', 80)->nullable();
            $table->text('reason');
            $table->string('medical_necessity_confirmation', 20)->default('confirmed');
            $table->timestamp('unblinded_at');
            $table->unsignedBigInteger('unblinded_by_user_id');
            $table->json('revealed_payload')->nullable();
            $table->timestamps();

            $table->index(['study_id', 'subject_id']);
        });

        $schema->create('iwrs_audit_trails', function (Blueprint $table) {
            $table->id();
            $table->string('event_type', 80);
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->unsignedBigInteger('study_id')->nullable();
            $table->unsignedBigInteger('site_id')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('actor_role', 80)->nullable();
            $table->string('source_system', 50)->default('iwrs');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->string('signature_meaning', 120)->nullable();
            $table->string('record_hash', 128)->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['event_type', 'occurred_at']);
            $table->index(['study_id', 'site_id', 'subject_id']);
            $table->index(['auditable_type', 'auditable_id']);
        });

        $schema->create('iwrs_notification_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('notification_type', 80);
            $table->unsignedBigInteger('study_id')->nullable();
            $table->unsignedBigInteger('site_id')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('recipient_email');
            $table->string('recipient_name')->nullable();
            $table->string('subject');
            $table->json('payload')->nullable();
            $table->string('status', 40)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'queued_at']);
        });

        $schema->create('iwrs_api_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_id')->unique();
            $table->string('source_system', 50)->default('edc');
            $table->string('endpoint');
            $table->string('method', 10);
            $table->unsignedBigInteger('study_id')->nullable();
            $table->unsignedBigInteger('site_id')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->string('idempotency_key')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique('idempotency_key');
            $table->index(['source_system', 'endpoint']);
        });

        $schema->table('randomizations', function (Blueprint $table) {
            $table->foreign('scheme_id')->references('id')->on('randomization_schemes')->nullOnDelete();
            $table->foreign('stratum_id')->references('id')->on('randomization_strata')->nullOnDelete();
            $table->foreign('list_entry_id')->references('id')->on('randomization_list_entries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->connection);

        $schema->table('randomizations', function (Blueprint $table) {
            $table->dropForeign(['scheme_id']);
            $table->dropForeign(['stratum_id']);
            $table->dropForeign(['list_entry_id']);
        });

        $schema->dropIfExists('iwrs_api_requests');
        $schema->dropIfExists('iwrs_notification_outbox');
        $schema->dropIfExists('iwrs_audit_trails');
        $schema->dropIfExists('unblinding_events');
        $schema->dropIfExists('replacement_kit_requests');
        $schema->dropIfExists('kit_returns');
        $schema->dropIfExists('kit_assignments');
        $schema->dropIfExists('resupply_requests');
        $schema->dropIfExists('shipment_items');
        $schema->dropIfExists('shipments');
        $schema->dropIfExists('kit_inventory');
        $schema->dropIfExists('drug_kits');
        $schema->dropIfExists('randomization_list_entries');
        $schema->dropIfExists('randomization_blocks');
        $schema->dropIfExists('randomization_strata');
        $schema->dropIfExists('randomization_schemes');
        $schema->dropIfExists('iwrs_study_settings');
    }
};
