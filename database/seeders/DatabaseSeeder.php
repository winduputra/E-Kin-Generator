<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserRhk;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            User::updateOrCreate(
                ['nip' => '199001012020011001'],
                [
                    'name' => 'Admin IT BPBJ',
                    'email' => 'admin@bpbj.local',
                    'jabatan' => 'IT Consultant / Administrator',
                    'role' => 'admin',
                    'preferred_model' => 'qwen2.5:3b',
                    'password' => 'password123',
                    'email_verified_at' => now(),
                ],
            );

            $asnAccounts = [
                ['name' => 'DODI HENDRAWAN, ST., MEP', 'nip' => '197006291998031004'],
                ['name' => 'Ir. FABIL HUDA', 'nip' => '196903261998031003'],
                ['name' => 'YAN SOPA, SE., MM', 'nip' => '198501202006041005'],
                ['name' => 'SRI RANTI, S.Sos., MM', 'nip' => '197702111998032001'],
                ['name' => 'ROSIDI, S.IP', 'nip' => '197012182000031003'],
                ['name' => 'SARIFUDDIN, SE', 'nip' => '197307141998031004'],
                ['name' => 'ACHMAD ADENAN, S. M', 'nip' => '197107182007011005'],
                ['name' => 'NORI HERMAWAN, S. AP', 'nip' => '198502282010011006'],
                ['name' => 'M. TAKIM', 'nip' => '197409292007011003'],
            ];

            $asnUsers = collect($asnAccounts)->map(fn (array $account): User => User::updateOrCreate(
                ['nip' => $account['nip']],
                [
                    'name' => $account['name'],
                    'email' => null,
                    'jabatan' => 'ASN BPBJ Provinsi Lampung',
                    'role' => 'user',
                    'preferred_model' => 'qwen2.5:3b',
                    'password' => 'P@ssw0rd',
                    'email_verified_at' => now(),
                ],
            ));

            $primaryAsn = $asnUsers->first();

            $rhk = UserRhk::firstOrCreate(
                [
                    'user_id' => $primaryAsn->id,
                    'tahun' => 2026,
                    'rhk_text' => 'Menyusun dan mengevaluasi dokumen pengadaan barang/jasa di lingkungan BPBJ Provinsi Lampung',
                ],
                [
                    'iki_text' => 'Persentase dokumen pengadaan yang diselesaikan tepat waktu (target 100%)',
                    'rencana_aksi' => 'Koordinasi dengan PPK, verifikasi kelengkapan dokumen, dan pelaporan hasil pengadaan bulanan.',
                    'is_active' => true,
                ],
            );

            if ($rhk->activityTemplates()->count() === 0) {
                $templates = [
                    ['judul_kegiatan' => 'Menyusun konsep dokumen pengadaan barang/jasa', 'satuan_output' => 'Dokumen'],
                    ['judul_kegiatan' => 'Memverifikasi kelengkapan dokumen penawaran penyedia', 'satuan_output' => 'Dokumen'],
                    ['judul_kegiatan' => 'Menyusun laporan evaluasi proses pengadaan', 'satuan_output' => 'Laporan'],
                    ['judul_kegiatan' => 'Mengoordinasikan rapat persiapan pengadaan dengan PPK', 'satuan_output' => 'Kegiatan'],
                ];

                foreach ($templates as $template) {
                    $rhk->activityTemplates()->create($template);
                }
            }
        });
    }
}
