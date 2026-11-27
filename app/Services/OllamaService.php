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
        $system = $this->systemPrompt($rhk->user?->jabatan)
            .' Konteks kegiatan hari ini adalah sumber utama. Fokus hanya pada konteks tersebut '
            .'dan jangan menambahkan kegiatan di luar konteks.';

        // The RHK is intentionally not sent here: it anchors the model to procurement wording.
        $pengadaanWarning = str_contains(mb_strtolower($context), 'pengadaan')
            ? ''
            : 'PENTING: Jangan sebut kata pengadaan sama sekali.';

        $prompt = <<<PROMPT
        {$pengadaanWarning}

        KONTEKS KEGIATAN HARI INI:
        {$context}

        Buat tepat 3 judul kegiatan harian yang berbeda berdasarkan konteks di atas.

        Aturan:
        1. Setiap judul harus mengandung objek atau tindakan yang disebut di konteks.
        2. Jangan menambahkan kegiatan yang tidak ada di konteks.
        3. Gunakan kata kerja berbeda: Memeriksa, Mengoordinasikan, Menyusun, Melaksanakan, Menginput, Menghadiri.
        4. Maksimal 12 kata.
        5. satuan_output hanya Dokumen, Laporan, Berita Acara, atau Kegiatan.
        6. Balas HANYA JSON array di root berisi tepat 3 objek, masing-masing hanya field judul_kegiatan dan satuan_output.

        {$pengadaanWarning}
        PROMPT;

        return array_slice(
            $this->parseActivities($this->ask($prompt, $system, $model, [
                'temperature' => 0.4,
                'num_predict' => 320,
                'num_ctx' => 4096,
            ])),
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
    private function ask(string $prompt, string $system, string $model, array $options = []): ?string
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
                    'keep_alive' => '30m',
                    'options' => array_merge([
                        'temperature' => 0.7,
                    ], $options),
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

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            $decoded = $this->decodeJsonFragment($raw);
        }

        if (! is_array($decoded)) {
            Log::warning('Respons JSON dari Ollama tidak dapat diparse.');

            return [];
        }

        $decoded = $this->pairTitleAndUnitArrays($decoded);

        $items = $this->extractItems($decoded);
        $normalized = [];
        $seen = [];

        foreach ($items as $item) {
            if (is_string($item)) {
                $judul = trim($item);
                $satuan = $this->inferSatuan($judul);
            } elseif (is_array($item) && isset($item['judul_kegiatan']) && is_string($item['judul_kegiatan'])) {
                $judul = trim($item['judul_kegiatan']);
                $satuan = trim((string) ($item['satuan_output'] ?? $this->inferSatuan($judul)));
            } else {
                continue;
            }

            if ($judul === '' || isset($seen[$judul])) {
                continue;
            }

            if (! in_array($satuan, self::SATUAN_OUTPUT, true)) {
                $satuan = $this->inferSatuan($judul);
            }

            $seen[$judul] = true;
            $normalized[] = [
                'judul_kegiatan' => $judul,
                'satuan_output' => $satuan,
            ];
        }

        return $normalized;
    }

    /**
     * Decode a JSON object/array embedded in extra model chatter.
     *
     * @return array<mixed>|null
     */
    private function decodeJsonFragment(string $raw): ?array
    {
        foreach ([['[', ']'], ['{', '}']] as [$open, $close]) {
            $start = strpos($raw, $open);
            $end = strrpos($raw, $close);

            if ($start === false || $end === false || $end <= $start) {
                continue;
            }

            $decoded = json_decode(substr($raw, $start, $end - $start + 1), true);

            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Pair the common {"judul_kegiatan": [...], "satuan_output": [...]} shape.
     *
     * @param  array<mixed>  $decoded
     * @return array<mixed>
     */
    private function pairTitleAndUnitArrays(array $decoded): array
    {
        if (! isset($decoded['judul_kegiatan']) || ! is_array($decoded['judul_kegiatan'])) {
            return $decoded;
        }

        $titles = $decoded['judul_kegiatan'];

        if (! array_is_list($titles) || $titles === []) {
            return $decoded;
        }

        foreach ($titles as $title) {
            if (! is_string($title)) {
                return $decoded;
            }
        }

        $units = $decoded['satuan_output'] ?? null;

        if (is_array($units) && array_is_list($units)) {
            return array_map(
                fn ($judul, $satuan) => ['judul_kegiatan' => $judul, 'satuan_output' => $satuan],
                $titles,
                $units,
            );
        }

        if (is_string($units)) {
            return array_map(
                fn ($judul) => ['judul_kegiatan' => $judul, 'satuan_output' => $units],
                $titles,
            );
        }

        return $decoded;
    }

    /**
     * Flatten the many JSON shapes small models produce into a list of items.
     *
     * @param  array<mixed>  $decoded
     * @return array<int, array<string, mixed>|string>
     */
    private function extractItems(array $decoded): array
    {
        if (array_is_list($decoded)) {
            $items = [];

            foreach ($decoded as $value) {
                if (is_array($value)) {
                    $items = array_merge($items, $this->extractItems($value));
                } elseif (is_string($value)) {
                    $items[] = $value;
                }
            }

            return $items;
        }

        if (isset($decoded['judul_kegiatan'])) {
            $value = $decoded['judul_kegiatan'];

            if (is_array($value)) {
                return $this->extractItems($value);
            }

            return [$decoded];
        }

        foreach (['activities', 'items', 'data'] as $key) {
            if (isset($decoded[$key]) && is_array($decoded[$key])) {
                return $this->extractItems($decoded[$key]);
            }
        }

        // Some models invent a wrapper key; use the first non-empty array value.
        foreach ($decoded as $value) {
            if (is_array($value) && $value !== []) {
                return $this->extractItems($value);
            }
        }

        return [$decoded];
    }

    /**
     * Infer a sensible output unit when the model only returns a title string.
     */
    private function inferSatuan(string $judul): string
    {
        $judul = mb_strtolower($judul);

        return match (true) {
            str_contains($judul, 'laporan') => 'Laporan',
            str_contains($judul, 'berita acara') => 'Berita Acara',
            str_contains($judul, 'rapat'),
            str_contains($judul, 'apel'),
            str_contains($judul, 'sosialisasi'),
            str_contains($judul, 'koordinasi') => 'Kegiatan',
            default => 'Dokumen',
        };
    }
}
