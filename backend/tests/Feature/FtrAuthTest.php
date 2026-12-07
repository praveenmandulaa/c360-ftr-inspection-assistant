<?php
namespace Tests\Feature;
use Tests\TestCase;
class FtrAuthTest extends TestCase {
    // Requires Phase 2 seeded development database; no database resets.
    public function test_seeded_login_and_protected_profile(): void {
        $r=$this->postJson('/api/auth/login',['employee_id'=>'QC001','password'=>'demo123'])->assertOk()->assertJsonPath('user.role','qc_engineer');
        $this->withToken($r->json('token'))->getJson('/api/auth/me')->assertOk()->assertJsonPath('user.employee_id','QC001');
    }
    public function test_missing_token_is_rejected(): void { $this->getJson('/api/auth/me')->assertUnauthorized(); }
    public function test_bad_token_is_rejected(): void { $this->withToken('invalid')->getJson('/api/auth/me')->assertUnauthorized(); }
    public function test_invalid_password_is_rejected(): void { $this->postJson('/api/auth/login',['employee_id'=>'QA001','password'=>'wrong'])->assertUnauthorized(); }
}
