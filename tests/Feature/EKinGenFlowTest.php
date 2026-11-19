<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserRhk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EKinGenFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@bpbj.local')->firstOrFail();
    }

    private function asn(): User
    {
        return User::where('email', 'asn@bpbj.local')->firstOrFail();
    }

    public function test_admin_can_open_core_pages(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')
            ->assertOk()
            ->assertSee('Workspace E-Kinerja');

        $this->actingAs($this->admin())->get('/user-rhks')->assertOk();
        $this->actingAs($this->admin())->get('/admin/users')
            ->assertOk()
            ->assertSee('Kelola User ASN');
    }

    public function test_admin_can_impersonate_asn_and_banner_is_visible(): void
    {
        $asn = $this->asn();

        $this->actingAs($this->admin())
            ->post("/admin/impersonate/{$asn->id}")
            ->assertRedirect(route('dashboard'));

        $this->assertSame($asn->id, session('impersonate_user_id'));

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Mode Bantu Input ASN')
            ->assertSee($asn->name);

        $this->post('/admin/impersonate-stop')->assertRedirect(route('dashboard'));
        $this->assertNull(session('impersonate_user_id'));
    }

    public function test_rhk_creation_generates_templates_and_daily_log_is_recorded(): void
    {
        Http::fake([
            '*' => Http::response([
                'response' => json_encode([
                    'activities' => [
                        ['judul_kegiatan' => 'Menyusun konsep dokumen pengadaan', 'satuan_output' => 'Dokumen'],
                        ['judul_kegiatan' => 'Memverifikasi dokumen penawaran', 'satuan_output' => 'Dokumen'],
                    ],
                ]),
            ], 200),
        ]);

        $admin = $this->admin();
        $asn = $this->asn();

        $this->actingAs($admin)->post("/admin/impersonate/{$asn->id}");

        $this->post('/user-rhks', [
            'rhk_text' => 'Mengelola dokumen pengadaan barang/jasa',
            'iki_text' => 'Persentase dokumen tepat waktu',
            'rencana_aksi' => 'Verifikasi dan koordinasi dengan PPK',
            'tahun' => 2026,
            'is_active' => '1',
        ])->assertRedirect(route('user-rhks.index'));

        $rhk = UserRhk::where('user_id', $asn->id)->latest('id')->firstOrFail();

        $this->assertSame(2, $rhk->activityTemplates()->count());

        $template = $rhk->activityTemplates()->firstOrFail();

        $this->post('/daily-logs', [
            'user_rhk_id' => $rhk->id,
            'activity_template_id' => $template->id,
            'final_narasi' => $template->judul_kegiatan,
            'kuantitas' => 2,
        ])->assertRedirect();

        $this->assertDatabaseHas('daily_logs', [
            'user_id' => $asn->id,
            'created_by' => $admin->id,
            'activity_template_id' => $template->id,
            'kuantitas' => 2,
        ]);

        $this->assertSame(1, $template->fresh()->used_count);
        $this->assertNotNull($template->fresh()->last_used_at);
    }

    public function test_model_switch_updates_active_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/switch-model', ['preferred_model' => 'qwen2.5:7b'])
            ->assertRedirect();

        $this->assertSame('qwen2.5:7b', $admin->fresh()->preferred_model);
    }

    public function test_model_switch_rejects_unknown_model(): void
    {
        $this->actingAs($this->admin())
            ->post('/switch-model', ['preferred_model' => 'not-a-real-model'])
            ->assertSessionHasErrors('preferred_model');
    }
}
