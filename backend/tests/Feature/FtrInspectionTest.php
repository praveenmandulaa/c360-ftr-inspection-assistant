<?php
namespace Tests\Feature;
use Tests\TestCase;
class FtrInspectionTest extends TestCase {
    private function token(): string { return $this->postJson('/api/auth/login',['employee_id'=>'QC001','password'=>'demo123'])->assertOk()->json('token'); }
    public function test_list_and_filter(): void { $this->withToken($this->token())->getJson('/api/ftr/inspections?week=2026-W49')->assertOk()->assertJsonPath('meta.total',7); }
    public function test_results(): void { $this->withToken($this->token()); $this->getJson('/api/ftr/inspections/INS-24-1031')->assertOk()->assertJsonPath('result','FAIL'); $this->getJson('/api/ftr/inspections/INS-24-1032')->assertOk()->assertJsonPath('result','PASS'); $this->getJson('/api/ftr/inspections/INS-24-1033')->assertOk()->assertJsonPath('result','FAIL'); }
    public function test_missing_token(): void { $this->getJson('/api/ftr/inspections')->assertUnauthorized(); }
    public function test_invalid_week(): void { $this->withToken($this->token())->getJson('/api/ftr/inspections?week=2026-W99')->assertUnprocessable(); }
}
