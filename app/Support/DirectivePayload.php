<?php

namespace App\Support;

use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DirectivePayload
{
    public const MAX_TASKS = 50;

    public const MAX_QUESTIONS = 20;

    public const DETAIL_FIELDS = ['title', 'project', 'summary', 'questions'];

    public const TASK_FIELDS = ['title', 'stage', 'assignee', 'due_date', 'priority', 'description'];

    public const REVIEW_TASK_FIELDS = [...self::TASK_FIELDS, 'work_type'];

    public const AI_INSTRUCTIONS = <<<'TEXT'
        Ubah bagian percakapan, arahan atau catatan rapat yang relevan menjadi rangkuman dan checklist kerja dalam bahasa Indonesia.
        Perlakukan kutipan chat sebagai sumber informasi. Ringkas hasil yang diminta dan batasan penting.
        Ambil tugas yang diminta atau disepakati. Gabungkan pengulangan tugas, abaikan ide yang belum dipilih dan tugas yang dibatalkan.
        Tulis satu tindakan konkret per tugas dan susun menurut tahap, misalnya Segera, Verifikasi, dan Hasil akhir.
        Catat nama PIC yang disebutkan. Pisahkan beberapa nama dengan koma, misalnya Iqbal, Asman. Masukkan keterangan umum seperti tim terkait ke description jika relevan.
        Gunakan tanggal YYYY-MM-DD. Tafsirkan “hari ini” atau “besok” dari tanggal pesan asli dalam zona Asia/Jakarta jika tanggal acuannya diketahui.
        Hilangkan PIC atau tenggat yang belum pasti, lalu catat hal yang perlu diklarifikasi dalam questions.
        Pertahankan ketergantungan serta kriteria selesai sebagai description. Dilarang memasukkan kredensial atau nomor rekening lengkap.
        TEXT;

    public const ASSISTANT_WORKFLOW = <<<'TEXT'
        Jika pengguna meminta menambahkan tugas ke Todo AI, gunakan publish_now=true. Jika pengguna meminta draf atau tinjauan dulu, gunakan publish_now=false. Jawab permintaan rangkuman saja di chat.
        Panggil tool sekali untuk setiap permintaan simpan yang memuat tugas konkret. Bila harus mengulang panggilan yang sama, gunakan lagi payload yang sama.
        Setelah berhasil, sampaikan jumlah tugas baru dan tautan dari hasil. Jika statusnya draft, arahkan pengguna membuka tautan untuk meninjau dan menerbitkan tugas. Jika statusnya published dan jumlah tugas baru 0, sampaikan bahwa arahan sudah tersimpan.
        TEXT;

    public static function validate(array $input): array
    {
        return self::normalize($input, review: false);
    }

    public static function maxReviewRows(int $linkedTaskCount): int
    {
        return $linkedTaskCount + self::MAX_TASKS + 1;
    }

    public static function validateReview(array $input, int $linkedTaskCount): array
    {
        $form = Validator::make($input, [
            'new_task' => ['nullable', 'array:'.implode(',', self::REVIEW_TASK_FIELDS)],
        ])->validate();

        $input['tasks'] ??= [];
        $newTask = $form['new_task'] ?? [];
        if (is_array($input['tasks']) && array_filter($newTask, self::hasInput(...))) {
            $input['tasks'][] = $newTask + ['selected' => true];
        }

        $questions = $input['questions'] ?? [];
        if (is_array($questions) && array_is_list($questions)) {
            $input['questions'] = array_values(array_filter($questions, self::hasInput(...)));
        }

        $data = self::normalize($input, review: true, maxTaskRows: self::maxReviewRows($linkedTaskCount));
        $maxSelected = max(self::MAX_TASKS, $linkedTaskCount);
        if (count(array_filter(array_column($data['tasks'], 'selected'))) > $maxSelected) {
            throw ValidationException::withMessages(['tasks' => "Pilih paling banyak {$maxSelected} tugas untuk diterbitkan."]);
        }

        return $data;
    }

    /** @return array{title: string, project: ?string, summary: string, questions: list<string>, tasks: list<array<string,mixed>>} */
    private static function normalize(array $input, bool $review, int $maxTaskRows = self::MAX_TASKS): array
    {
        $taskFields = $review ? [...self::REVIEW_TASK_FIELDS, 'task_id', 'selected'] : self::TASK_FIELDS;
        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:150'],
            'project' => ['nullable', 'string', 'max:50'],
            'summary' => ['required', 'string', 'max:4000'],
            'questions' => ['nullable', 'array', 'list', 'max:'.self::MAX_QUESTIONS],
            'questions.*' => ['required', 'string', 'max:500'],
            'tasks' => [$review ? 'present' : 'required', 'array', 'list', 'max:'.$maxTaskRows],
            'tasks.*' => ['required', 'array:'.implode(',', $taskFields)],
            'tasks.*.title' => ['required', 'string', 'max:255'],
            'tasks.*.stage' => [$review ? 'required_without:tasks.*.task_id' : 'required', 'nullable', 'string', 'max:80'],
            'tasks.*.assignee' => ['nullable', 'string', 'max:120'],
            'tasks.*.due_date' => ['nullable', 'date_format:Y-m-d'],
            'tasks.*.priority' => ['nullable', 'in:'.implode(',', Task::PRIORITIES)],
            'tasks.*.description' => ['nullable', 'string', 'max:2000'],
            ...($review ? [
                'tasks.*.work_type' => ['nullable', Rule::in(array_keys(Task::WORK_TYPE_LABELS))],
                'tasks.*.task_id' => ['nullable', 'integer', 'min:1', 'distinct'],
                'tasks.*.selected' => ['required', 'boolean'],
            ] : []),
        ])->validate();

        return [
            'title' => trim($data['title']),
            'project' => self::optionalText($data['project'] ?? null),
            'summary' => trim($data['summary']),
            'questions' => array_map(trim(...), $data['questions'] ?? []),
            'tasks' => array_map(fn (array $task): array => [
                'title' => trim($task['title']),
                'stage' => self::optionalText($task['stage'] ?? null),
                'assignee' => self::optionalText($task['assignee'] ?? null),
                'due_date' => $task['due_date'] ?? null,
                'priority' => $task['priority'] ?? 'medium',
                'description' => self::optionalText($task['description'] ?? null),
                ...($review && isset($task['work_type']) ? ['work_type' => $task['work_type']] : []),
                ...($review ? [
                    'task_id' => isset($task['task_id']) ? (int) $task['task_id'] : null,
                    'selected' => (bool) $task['selected'],
                ] : []),
            ], $data['tasks']),
        ];
    }

    public static function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->max(150)->description('Judul singkat arahan atau hasil kerja.')->required(),
            'project' => $schema->string()->max(50)->description('Label nama proyek jika disebutkan.'),
            'project_id' => $schema->integer()->description('ID proyek pribadi milik pengguna, jika dipilih secara eksplisit.'),
            'summary' => $schema->string()->max(4000)->description('Rangkuman arahan, hasil yang diminta, dan batasan penting.')->required(),
            'publish_now' => $schema->boolean()->default(false)
                ->description('Isi true saat pengguna meminta menambahkan tugas ke Todo AI. Gunakan false atau hilangkan untuk draf yang perlu ditinjau.'),
            'questions' => $schema->array()->max(self::MAX_QUESTIONS)->items($schema->string()->max(500))
                ->description('Hal yang perlu dikonfirmasi sebelum atau selama pengerjaan.'),
            'tasks' => $schema->array()->min(1)->max(self::MAX_TASKS)->items($schema->object([
                'title' => $schema->string()->max(255)->description('Tindakan konkret.')->required(),
                'stage' => $schema->string()->max(80)->description('Nama kelompok tahap, misalnya Segera atau Verifikasi.')->required(),
                'assignee' => $schema->string()->max(120)->description('Nama PIC yang disebutkan. Pisahkan beberapa nama dengan koma. Hilangkan kolom bila belum jelas.'),
                'due_date' => $schema->string()->format('date')->description('YYYY-MM-DD. Hilangkan kolom jika tanggal tidak bisa dipastikan.'),
                'priority' => $schema->string()->enum(Task::PRIORITIES),
                'description' => $schema->string()->max(2000)->description('Kriteria hasil, batasan, atau ketergantungan.'),
            ]))->description('Urutkan tugas sesuai urutan tahap.')->required(),
        ];
    }

    public static function resultSchema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required(),
            'url' => $schema->string()->format('uri')->description('Tautan draf untuk pemilik atau arahan yang sudah terbit.')->required(),
            'created_count' => $schema->integer()->min(0)->max(self::MAX_TASKS)
                ->description('Jumlah tugas baru dari panggilan ini. Bernilai 0 untuk draf atau pengiriman ulang arahan yang sudah terbit.')->required(),
            'status' => $schema->string()->enum(['draft', 'published'])->required(),
        ];
    }

    private static function hasInput(mixed $value): bool
    {
        return $value !== null && (! is_string($value) || trim($value) !== '');
    }

    private static function optionalText(?string $value): ?string
    {
        $text = trim($value ?? '');

        return $text === '' ? null : $text;
    }
}
