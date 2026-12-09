<?php

namespace App\Imports;

use App\Enums\Gender;
use App\Models\Classroom;
use App\Models\Election;
use App\Models\Voter;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class VotersImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    public int $duplicateCount = 0;

    /**
     * @var list<string>
     */
    public array $errors = [];

    public function __construct(
        public readonly Election $election,
        public readonly bool $autoCreateClassrooms = false,
    ) {}

    /**
     * @param  Collection<int, Collection<string, mixed>>  $collection
     */
    public function collection(Collection $collection): void
    {
        $classroomsByKey = Classroom::query()
            ->get()
            ->keyBy(static fn (Classroom $classroom): string => mb_strtolower(trim($classroom->name)));

        $existingNisns = Voter::query()
            ->where('election_id', $this->election->id)
            ->pluck('nisn')
            ->flip()
            ->all();

        foreach ($collection as $index => $row) {
            $rowNumber = $index + 2; // Account for heading row
            $data = is_array($row) ? $row : $row->toArray();

            $rawNisn = $data['nisn'] ?? '';
            $nisn = is_float($rawNisn)
                ? sprintf('%.0f', $rawNisn)
                : trim((string) $rawNisn);
            $name = trim((string) ($data['nama_lengkap'] ?? $data['nama'] ?? $data['name'] ?? ''));
            $className = trim((string) ($data['nama_kelas'] ?? $data['kelas'] ?? $data['classroom'] ?? ''));
            $rawGender = $data['jenis_kelamin'] ?? $data['jk'] ?? $data['gender'] ?? $data['lp'] ?? null;
            $gender = Gender::fromFlexible($rawGender !== null ? (string) $rawGender : null);

            if ($nisn === '' && $name === '' && $className === '') {
                continue;
            }

            if ($nisn === '' || $name === '' || $className === '') {
                $this->errors[] = "Baris {$rowNumber}: Kolom NISN, Nama Lengkap, dan Nama Kelas wajib diisi.";

                continue;
            }

            if (strlen($nisn) > 20) {
                $this->errors[] = "Baris {$rowNumber}: NISN \"{$nisn}\" melebihi 20 karakter.";

                continue;
            }

            if (isset($existingNisns[$nisn])) {
                $this->duplicateCount++;
                $this->errors[] = "Baris {$rowNumber}: NISN \"{$nisn}\" duplikat pada periode pemilihan ini.";

                continue;
            }

            $classKey = mb_strtolower($className);
            $classroom = $classroomsByKey->get($classKey);

            if ($classroom === null) {
                if ($this->autoCreateClassrooms) {
                    $gradeLevel = $this->inferGradeLevel($className);
                    $classroom = Classroom::query()->create([
                        'name' => $className,
                        'grade_level' => $gradeLevel,
                    ]);
                    $classroomsByKey->put($classKey, $classroom);
                } else {
                    $this->errors[] = "Baris {$rowNumber}: Kelas \"{$className}\" belum terdaftar di master Data Kelas.";

                    continue;
                }
            }

            Voter::query()->create([
                'election_id' => $this->election->id,
                'classroom_id' => $classroom->id,
                'nisn' => $nisn,
                'name' => $name,
                'gender' => $gender?->value,
                'has_voted' => false,
            ]);

            $existingNisns[$nisn] = true;
            $this->importedCount++;
        }
    }

    private function inferGradeLevel(string $className): int
    {
        if (preg_match('/(\d{1,2})/', $className, $matches) === 1) {
            $grade = (int) $matches[1];

            if ($grade >= 1 && $grade <= 12) {
                return $grade;
            }
        }

        return 7;
    }
}
