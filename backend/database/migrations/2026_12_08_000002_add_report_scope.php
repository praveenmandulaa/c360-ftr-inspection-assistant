<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::table('report_jobs',fn(Blueprint $t)=>$t->text('scope_ids')->nullable()); } public function down(): void { Schema::table('report_jobs',fn(Blueprint $t)=>$t->dropColumn('scope_ids')); } };
