<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) { $t->string('employee_id',40)->nullable(); $t->string('role',32)->default('qc_engineer'); });
        DB::statement('CREATE UNIQUE INDEX users_employee_id_unique ON users (employee_id) WHERE employee_id IS NOT NULL');
        Schema::create('projects', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->string('code',16)->unique(); $t->string('name'); });
        Schema::create('project_user', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->foreignId('project_id')->constrained('projects'); $t->foreignId('user_id')->constrained('users'); $t->unique(['project_id','user_id']); });
        Schema::create('checklist_templates', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->string('activity')->unique(); });
        Schema::create('checklist_template_items', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->foreignId('checklist_template_id')->constrained(); $t->string('code',24); $t->text('description'); $t->boolean('critical'); $t->unique(['checklist_template_id','code']); });
        Schema::create('defect_categories', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->string('name',100)->unique(); });
        Schema::create('inspections', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->string('reference',40)->unique(); $t->foreignId('project_id')->constrained(); $t->foreignId('checklist_template_id')->constrained(); $t->string('location'); $t->string('trade'); $t->string('inspector'); $t->date('inspected_on'); $t->text('remarks'); $t->index(['project_id','inspected_on']); $t->index('inspected_on'); });
        Schema::create('inspection_items', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->foreignId('inspection_id')->constrained(); $t->foreignId('checklist_template_item_id')->constrained(); $t->boolean('passed'); $t->text('remarks')->nullable(); $t->unique(['inspection_id','checklist_template_item_id']); });
        Schema::create('ai_suggestions', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->foreignId('inspection_id')->constrained(); $t->foreignId('user_id')->constrained(); $t->string('engine',20); $t->string('model')->nullable(); $t->string('prompt_hash',64)->nullable(); $t->json('suggestion')->nullable(); $t->json('trace')->nullable(); $t->boolean('valid')->default(false); });
        Schema::create('validation_checks', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->foreignId('ai_suggestion_id')->constrained(); $t->string('code',64); $t->boolean('passed'); $t->text('detail'); $t->unique(['ai_suggestion_id','code']); });
        Schema::create('ncrs', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->foreignId('inspection_id')->unique()->constrained(); $t->foreignId('ai_suggestion_id')->unique()->constrained(); $t->foreignId('user_id')->constrained(); $t->string('category'); $t->string('severity',20); $t->json('cited'); $t->text('summary'); $t->text('action'); $t->string('model')->nullable(); $t->string('prompt_hash',64)->nullable(); $t->json('validator_result'); });
        Schema::create('report_jobs', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->uuid('public_id')->unique(); $t->foreignId('user_id')->constrained(); $t->foreignId('project_id')->nullable()->constrained(); $t->string('week',8); $t->string('idempotency_key',128); $t->string('request_hash',64); $t->string('status',20)->default('queued'); $t->unsignedInteger('attempts')->default(0); $t->unsignedInteger('progress')->default(0); $t->string('blob_path')->nullable(); $t->text('error')->nullable(); $t->unique(['user_id','idempotency_key']); });
        Schema::create('ai_execution_logs', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->foreignId('inspection_id')->constrained(); $t->string('model'); $t->string('prompt_hash',64)->nullable(); $t->unsignedInteger('input_tokens')->default(0); $t->unsignedInteger('output_tokens')->default(0); $t->unsignedInteger('latency_ms')->default(0); $t->string('validator_outcome',32); $t->index('created_at'); });
        Schema::create('audit_logs', function (Blueprint $t) { $t->id(); $t->timestamps(); $t->foreignId('user_id')->nullable()->constrained(); $t->string('event',100); $t->string('subject_type',100); $t->string('subject_id',64); $t->json('context')->nullable(); });

    }
    public function down(): void {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('ai_execution_logs');
        Schema::dropIfExists('report_jobs');
        Schema::dropIfExists('ncrs');
        Schema::dropIfExists('validation_checks');
        Schema::dropIfExists('ai_suggestions');
        Schema::dropIfExists('inspection_items');
        Schema::dropIfExists('inspections');
        Schema::dropIfExists('defect_categories');
        Schema::dropIfExists('checklist_template_items');
        Schema::dropIfExists('checklist_templates');
        Schema::dropIfExists('project_user');
        Schema::dropIfExists('projects');
        DB::statement('DROP INDEX users_employee_id_unique ON users');
        Schema::table('users', function (Blueprint $t) { $t->dropColumn(['employee_id','role']); });
    }
};
