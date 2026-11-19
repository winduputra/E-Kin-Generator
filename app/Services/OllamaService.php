<?php

namespace App\Services;

use App\Models\UserRhk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OllamaService
{
    /**
     * Allowed satuan output values for generated activities.
     *
     * @var list<string>
     */
    private const SATUAN_OUTPUT = ['Dokumen', 'Laporan', 'Berita Acara', 'Kegiatan'];

    /**
     * Decompose an RHK/IKI/rencana aksi into 15 daily activity templates and persist them.
     *
     * @return array<int, array{judul_kegiatan: string, satuan_output: string}>
     */
    public function decomposeRhk(UserRhk $rhk, string $model): array
    {
        $system = $this->systemPrompt($rhk->user?->jabatan);

        $prompt = <<<PROMPT
        Uraikan Rencana Hasil Kerja (RHK) berikut menjadi tepat 15 variasi judul kegiatan harian operasional
        yang biasa dicatat ASN pada aplikasi e-Kinerja BKN.

        RHK: {$rhk->rhk_text}
        IKI: {$rhk->iki_text}
        Rencana Aksi: {$rhk->rencana_aksi}

        Ketentuan:
        - Gunakan kalimat singkat berbahasa Indonesia baku birokrasi.
        - Setiap judul diawali kata kerja operasional (menyusun, memverifikasi, mengoordinasikan, dan sebagainya).
        - Satuan output hanya boleh salah satu dari: Dokumen, Laporan, Berita Acara, Kegiatan.
        - Keluarkan HANYA JSON array dengan format:
          [{"judul_kegiatan": "Menyusun ...", "satuan_output": "Dokumen"}]
        - Tanpa penjelasan, tanpa markdown, tanpa teks tambahan.
        PROMPT;

        $activities = array_slice(
            $this->parseActivities($this->ask($prompt, $system, $model)),
            0,
            15,
        );

        if ($activities === []) {
            Log::warning('Ollama tidak menghasilkan template kegiatan.', ['user_rhk_id' => $rhk->id]);

            return [];
        }

        return DB::transaction(function () use ($rhk, $activities): array {
            // Regenerating the bank replaces stale templates; historical logs keep their narrative.
            $rhk->activityTemplates()->delete();

            foreach ($activities as $activity) {
                $rhk->activityTemplates()->create([
                    'judul_kegiatan' => $activity['judul_kegiatan'],
                    'satuan_output' => $activity['satuan_output'],
                ]);
            }

            return $activities;
        });
    }

    /**
     * Generate 3 contextual daily activity titles without persisting them.
     *
     * @return array<int, array{judul_kegiatan: string, satuan_output: string}>
     */
    public function generateContextualActivities(UserRhk $rhk, string $context, string $model): array
    {
        $system = $this->systemPrompt($rhk->user?->jabatan);

        $prompt = <<<PROMPT
        Buat tepat 3 variasi judul kegiatan harian yang spesifik berdasarkan konteks kegiatan hari ini
        yang diinput oleh ASN, dan pastikan tetap selaras dengan RHK yang menjadi tanggung jawabnya.

        RHK: {$rhk->rhk_text}
        IKI: {$rhk->iki_text}
        Rencana Aksi: {$rhk->rencana_aksi}
        Konteks Kegiatan Hari Ini: {$context}

        Ketentuan:
        - Gunakan kalimat singkat berbahasa Indonesia baku birokrasi.
        - Setiap judul diawali kata kerja operasional dan spesifik terhadap konteks di atas.
        - Satuan output hanya boleh salah satu dari: Dokumen, Laporan, Berita Acara, Kegiatan.
        - Keluarkan HANYA JSON array dengan format:
          [{"judul_kegiatan": "Menyusun ...", "satuan_output": "Dokumen"}]
        - Tanpa penjelasan, tanpa markdown, tanpa teks tambahan.
        PROMPT;

        return array_slice(
            $this->parseActivities($this->ask($prompt, $system, $model)),
            0,
            3,
        );
    }

    /**
     * Build the shared bureaucratic system prompt.
     */
    private function systemPrompt(?string $jabatan): string
    {
        $jabatan = $jabatan ?: 'ASN Pemerintah Provinsi Lampung';

        return 'Anda adalah asisten penyusun E-Kinerja ASN Pemerintah Provinsi Lampung yang memahami '
            .'PermenPANRB dan ketentuan e-Kinerja BKN. Pengguna saat ini menjabat sebagai '.$jabatan.'. '
            .'Gunakan bahasa Indonesia baku birokrasi, kata kerja operasional yang terukur, tanpa opini, '
            .'tanpa basa-basi, dan selalu patuhi format JSON yang diminta.';
    }

    /**
     * Call the Ollama generate endpoint safely.
     */
    private function ask(string $prompt, string $system, string $model): ?string
    {
        $model = $model !== '' ? $model : (string) config('services.ollama.default_model');

        try {
            $response = Http::timeout(120)
                ->acceptJson()
                ->post($this->endpoint(), [
                    'model' => $model,
                    'prompt' => $prompt,
                    'system' => $system,
                    'stream' => false,
                    'format' => 'json',
                    'options' => [
                        'temperature' => 0.7,
                    ],
                ]);

            if ($response->failed()) {
                Log::error('Ollama mengembalikan respons gagal.', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            $raw = $response->json('response');

            return is_string($raw) ? $raw : null;
        } catch (\Throwable $exception) {
            Log::error('Permintaan ke server Ollama gagal.', [
                'endpoint' => $this->endpoint(),
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Resolve the Ollama generate endpoint.
     */
    private function endpoint(): string
    {
        return rtrim((string) config('services.ollama.base_url'), '/').'/api/generate';
    }

    /**
     * Parse and normalize the JSON activities returned by the model.
     *
     * @return array<int, array{judul_kegiatan: string, satuan_output: string}>
     */
    private function parseActivities(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $raw = trim($raw);

        // Models occasionally wrap JSON in markdown fences despite being told not to.
        $raw = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw) ?? $raw;
        $raw = trim($raw);

        $start = strpos($raw, '[');
        $end = strrpos($raw, ']');

        if ($start !== false && $end !== false && $end > $start) {
            $raw = substr($raw, $start, $end - $start + 1);
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            Log::warning('Respons JSON dari Ollama tidak dapat diparse.');

            return [];
        }

        $items = $decoded;

        if (isset($decoded['judul_kegiatan'])) {
            $items = [$decoded];
        } else {
            foreach (['activities', 'items', 'data'] as $key) {
                if (isset($decoded[$key]) && is_array($decoded[$key])) {
                    $items = $decoded[$key];

                    break;
                }
            }
        }

        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item) || ! isset($item['judul_kegiatan'])) {
                continue;
            }

            $judul = trim((string) $item['judul_kegiatan']);

            if ($judul === '') {
                continue;
            }

            $satuan = trim((string) ($item['satuan_output'] ?? 'Dokumen'));

            if (! in_array($satuan, self::SATUAN_OUTPUT, true)) {
                $satuan = 'Dokumen';
            }

            $normalized[] = [
                'judul_kegiatan' => $judul,
                'satuan_output' => $satuan,
            ];
        }

        return $normalized;
    }
}
