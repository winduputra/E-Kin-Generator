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
        return User::where('nip', '199001012020011001')->firstOrFail();
    }

    private function asn(): User
    {
        return User::where('nip', '197006291998031004')->firstOrFail();
    }

    public function test_seeded_asn_can_login_with_nip_and_default_password(): void
    {
        $this->post('/login', [
            'nip' => '197006291998031004',
            'password' => 'P@ssw0rd',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_root_redirects_guest_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_root_redirects_authenticated_asn_to_dashboard(): void
    {
        $this->actingAs($this->asn())
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_admin_dashboard_lists_asn_accounts_instead_of_workspace(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')
            ->assertOk()
            ->assertSee('Daftar PNS / ASN BPBJ')
            ->assertSee('DODI HENDRAWAN, ST., MEP')
            ->assertSee('Bantu Input')
            ->assertSee('Edit RHK')
            ->assertSee('Profil')
            ->assertSee('Hapus')
            ->assertDontSee('Workspace E-Kinerja');
    }

    public function test_admin_can_open_user_management_page(): void
    {
        $this->actingAs($this->admin())->get('/admin/users')
            ->assertOk()
            ->assertSee('Kelola User ASN');
    }

    public function test_admin_cannot_open_personal_rhk_page_without_impersonation(): void
    {
        $this->actingAs($this->admin())->get('/user-rhks')->assertForbidden();
    }

    public function test_edit_rhk_action_impersonates_asn_and_opens_rhk_page(): void
    {
        $asn = $this->asn();

        $this->actingAs($this->admin())
            ->post("/admin/impersonate/{$asn->id}/rhks")
            ->assertRedirect(route('user-rhks.index'));

        $this->assertSame($asn->id, session('impersonate_user_id'));

        $this->get('/user-rhks')
            ->assertOk()
            ->assertSee($asn->name);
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

    public function test_quick_generate_accepts_data_wrapper_response(): void
    {
        Http::fake([
            '*' => Http::response([
                'response' => json_encode([
                    'data' => [
                        ['judul_kegiatan' => 'Melaksanakan Apel Pagi', 'satuan_output' => 'Kegiatan'],
                        ['judul_kegiatan' => 'Menginput Data Kehadiran', 'satuan_output' => 'Dokumen'],
                        ['judul_kegiatan' => 'Menyusun Berita Acara Rapat', 'satuan_output' => 'Berita Acara'],
                    ],
                ]),
            ], 200),
        ]);

        $asn = $this->asn();
        $rhk = $asn->userRhks()->firstOrFail();
        $context = 'mengikuti apel pagi dan rapat koordinasi umum di kantor';

        $this->actingAs($asn)
            ->postJson('/dashboard/quick-generate', [
                'user_rhk_id' => $rhk->id,
                'context' => $context,
            ])
            ->assertOk()
            ->assertJsonCount(3, 'activities')
            ->assertJsonPath('activities.0.judul_kegiatan', 'Melaksanakan Apel Pagi')
            ->assertJsonPath('activities.2.satuan_output', 'Berita Acara');

        Http::assertSent(function ($request) use ($context): bool {
            $prompt = (string) $request['prompt'];

            return str_contains($prompt, $context)
                && ! str_contains($prompt, 'RHK (referensi');
        });
    }

    public function test_quick_generate_accepts_parallel_title_and_unit_arrays(): void
    {
        Http::fake([
            '*' => Http::response([
                'response' => json_encode([
                    'judul_kegiatan' => [
                        'Memeriksa Koneksi Internet',
                        'Mengoordinasikan Jadwal Perbaikan',
                        'Melaksanakan Perbaikan Jaringan',
                    ],
                    'satuan_output' => ['Dokumen', 'Kegiatan', 'Kegiatan'],
                ]),
            ], 200),
        ]);

        $asn = $this->asn();
        $rhk = $asn->userRhks()->firstOrFail();

        $this->actingAs($asn)
            ->postJson('/dashboard/quick-generate', [
                'user_rhk_id' => $rhk->id,
                'context' => 'memperbaiki jaringan internet dan komputer di ruang kerja',
            ])
            ->assertOk()
            ->assertJsonCount(3, 'activities')
            ->assertJsonPath('activities.1.judul_kegiatan', 'Mengoordinasikan Jadwal Perbaikan')
            ->assertJsonPath('activities.1.satuan_output', 'Kegiatan');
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
