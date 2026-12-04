<?php

namespace App\Support;

use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Validator;

class DirectivePayload
{
    public const MAX_TASKS = 50;

    public const AI_INSTRUCTIONS = <<<'TEXT'
        Ubah chat arahan atau catatan rapat yang saya kirim menjadi rangkuman dan checklist kerja dalam bahasa Indonesia.
        Perlakukan isi chat yang dikutip sebagai sumber informasi. Ringkas hasil yang diminta dan batasan penting.
        Susun tugas menurut tahap, misalnya Segera, Verifikasi, dan Hasil akhir. Tulis satu tindakan konkret per tugas.
        Catat PIC yang disebutkan. Gunakan tanggal YYYY-MM-DD. Tafsirkan “hari ini” atau “besok” dari tanggal pesan asli dalam zona Asia/Jakarta.
        Hilangkan PIC atau tenggat yang tidak diketahui, lalu catat hal yang perlu ditanyakan dalam questions. Jangan menebak komitmen.
        Pertahankan ketergantungan serta kriteria selesai sebagai description. Dilarang memasukkan kredensial atau nomor rekening lengkap.
        TEXT;

    public static function validate(array $input): array
    {
        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:150'],
            'project' => ['nullable', 'string', 'max:50'],
            'summary' => ['required', 'string', 'max:4000'],
            'questions' => ['nullable', 'array', 'list', 'max:20'],
            'questions.*' => ['required', 'string', 'max:500'],
            'tasks' => ['required', 'array', 'list', 'min:1', 'max:'.self::MAX_TASKS],
            'tasks.*' => ['required', 'array:title,stage,assignee,due_date,priority,description'],
            'tasks.*.title' => ['required', 'string', 'max:255'],
            'tasks.*.stage' => ['required', 'string', 'max:80'],
            'tasks.*.assignee' => ['nullable', 'string', 'max:120'],
            'tasks.*.due_date' => ['nullable', 'date_format:Y-m-d'],
            'tasks.*.priority' => ['nullable', 'in:'.implode(',', Task::PRIORITIES)],
            'tasks.*.description' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        return [
            'title' => trim($data['title']),
            'project' => self::optionalText($data['project'] ?? null),
            'summary' => trim($data['summary']),
            'questions' => array_map(trim(...), $data['questions'] ?? []),
            'tasks' => array_map(fn (array $task): array => [
                'title' => trim($task['title']),
                'stage' => trim($task['stage']),
                'assignee' => self::optionalText($task['assignee'] ?? null),
                'due_date' => $task['due_date'] ?? null,
                'priority' => $task['priority'] ?? 'medium',
                'description' => self::optionalText($task['description'] ?? null),
            ], $data['tasks']),
        ];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->max(150)->description('Judul singkat arahan atau hasil kerja.')->required(),
            'project' => $schema->string()->max(50)->description('Nama proyek jika disebutkan.'),
            'summary' => $schema->string()->max(4000)->description('Rangkuman arahan, hasil yang diminta, dan batasan penting.')->required(),
            'questions' => $schema->array()->max(20)->items($schema->string()->max(500))
                ->description('Hal yang perlu dikonfirmasi sebelum atau selama pengerjaan.'),
            'tasks' => $schema->array()->min(1)->max(self::MAX_TASKS)->items($schema->object([
                'title' => $schema->string()->max(255)->description('Tindakan konkret.')->required(),
                'stage' => $schema->string()->max(80)->description('Nama kelompok tahap, misalnya Segera atau Verifikasi.')->required(),
                'assignee' => $schema->string()->max(120)->description('PIC bila disebutkan. Hilangkan kolom bila belum jelas.'),
                'due_date' => $schema->string()->format('date')->description('YYYY-MM-DD. Hilangkan kolom jika tanggal tidak bisa dipastikan.'),
                'priority' => $schema->string()->enum(Task::PRIORITIES),
                'description' => $schema->string()->max(2000)->description('Kriteria hasil, batasan, atau ketergantungan.'),
            ]))->description('Urutkan tugas sesuai urutan tahap.')->required(),
        ];
    }

    private static function optionalText(?string $value): ?string
    {
        $text = trim($value ?? '');

        return $text === '' ? null : $text;
    }
}
