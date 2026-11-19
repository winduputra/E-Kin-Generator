<?php

namespace Database\Seeders;

use App\Models\ActivityTemplate;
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
            $admin = User::updateOrCreate(
                ['email' => 'admin@bpbj.local'],
                [
                    'name' => 'Admin IT BPBJ',
                    'nip' => '199001012020011001',
                    'jabatan' => 'IT Consultant / Administrator',
                    'role' => 'admin',
                    'preferred_model' => 'qwen2.5:3b',
                    'password' => 'password123',
                    'email_verified_at' => now(),
                ],
            );

            $asn = User::updateOrCreate(
                ['email' => 'asn@bpbj.local'],
                [
                    'name' => 'Kabag LPSE',
                    'nip' => '198505152010011002',
                    'jabatan' => 'Kepala Bagian LPSE',
                    'role' => 'user',
                    'preferred_model' => 'qwen2.5:3b',
                    'password' => 'password123',
                    'email_verified_at' => now(),
                ],
            );

            $rhk = UserRhk::firstOrCreate(
                [
                    'user_id' => $asn->id,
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
