<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ElectionStatus;
use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClassroomRequest;
use App\Models\Classroom;
use App\Models\Election;
use App\Models\Voter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    /** @var list<int> */
    private const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    /** @var array<string, string> */
    private const SORT_OPTIONS = [
        'name_asc' => 'Nama Kelas (A – Z)',
        'name_desc' => 'Nama Kelas (Z – A)',
        'grade_asc' => 'Tingkat Terendah (A – Z)',
        'grade_desc' => 'Tingkat Tertinggi (Z – A)',
        'students_desc' => 'Jumlah Siswa Terbanyak',
        'students_asc' => 'Jumlah Siswa Tersedikit',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('create', Classroom::class);

        $elections = Election::query()->latest()->get();
        $rawElectionParam = $request->query('election_id');

        if ($rawElectionParam === 'all') {
            $selectedElectionId = null;
            $electionParamValue = 'all';
        } elseif ($request->filled('election_id')) {
            $selectedElectionId = $request->integer('election_id') ?: null;
            $electionParamValue = $selectedElectionId ? (string) $selectedElectionId : 'all';
        } else {
            $defaultElection = $elections->firstWhere('status', ElectionStatus::Active) ?? $elections->first();
            $selectedElectionId = $defaultElection?->id;
            $electionParamValue = $selectedElectionId ? (string) $selectedElectionId : 'all';
        }

        $search = trim((string) $request->input('search', ''));
        $gradeLevel = $request->integer('grade_level');
        $sort = (string) $request->input('sort', 'name_asc');
        $perPage = $request->integer('per_page', 25);

        if (! array_key_exists($sort, self::SORT_OPTIONS)) {
            $sort = 'name_asc';
        }

        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 25;
        }

        $availableGrades = Classroom::query()
            ->select('grade_level')
            ->distinct()
            ->orderBy('grade_level')
            ->pluck('grade_level');

        $baseFilter = Classroom::query()
            ->when($gradeLevel > 0, fn ($q) => $q->where('grade_level', $gradeLevel))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"));

        $voterScope = static function ($query) use ($selectedElectionId): void {
            if ($selectedElectionId !== null) {
                $query->where('election_id', $selectedElectionId);
            }
        };

        $classroomsQuery = (clone $baseFilter)
            ->withCount([
                'voters',
                'voters as scoped_voters_count' => $voterScope,
                'voters as male_voters_count' => static function ($query) use ($selectedElectionId): void {
                    if ($selectedElectionId !== null) {
                        $query->where('election_id', $selectedElectionId);
                    }
                    $query->where('gender', Gender::Male->value);
                },
                'voters as female_voters_count' => static function ($query) use ($selectedElectionId): void {
                    if ($selectedElectionId !== null) {
                        $query->where('election_id', $selectedElectionId);
                    }
                    $query->where('gender', Gender::Female->value);
                },
            ]);

        match ($sort) {
            'name_desc' => $classroomsQuery->orderBy('name', 'desc'),
            'grade_asc' => $classroomsQuery->orderBy('grade_level', 'asc')->orderBy('name', 'asc'),
            'grade_desc' => $classroomsQuery->orderBy('grade_level', 'desc')->orderBy('name', 'desc'),
            'students_desc' => $classroomsQuery->orderBy('scoped_voters_count', 'desc')->orderBy('name', 'asc'),
            'students_asc' => $classroomsQuery->orderBy('scoped_voters_count', 'asc')->orderBy('name', 'asc'),
            default => $classroomsQuery->orderBy('name', 'asc'),
        };

        $classrooms = $classroomsQuery
            ->paginate($perPage)
            ->withQueryString();

        $filteredClassroomIds = (clone $baseFilter)->select('id');

        $aggregate = Voter::query()
            ->whereIn('classroom_id', $filteredClassroomIds)
            ->when($selectedElectionId !== null, fn ($q) => $q->where('election_id', $selectedElectionId))
            ->selectRaw('COUNT(*) as total_students')
            ->selectRaw("SUM(CASE WHEN gender = 'L' THEN 1 ELSE 0 END) as total_male")
            ->selectRaw("SUM(CASE WHEN gender = 'P' THEN 1 ELSE 0 END) as total_female")
            ->first();

        $totalStudents = (int) ($aggregate->total_students ?? 0);
        $totalMale = (int) ($aggregate->total_male ?? 0);
        $totalFemale = (int) ($aggregate->total_female ?? 0);

        $summary = [
            'total_classrooms' => $classrooms->total(),
            'total_male' => $totalMale,
            'total_female' => $totalFemale,
            'total_students' => $totalStudents,
            'total_unspecified' => max(0, $totalStudents - $totalMale - $totalFemale),
        ];

        return view('admin.classrooms.index', [
            'classrooms' => $classrooms,
            'elections' => $elections,
            'selectedElectionId' => $selectedElectionId,
            'electionParamValue' => $electionParamValue,
            'availableGrades' => $availableGrades,
            'search' => $search,
            'selectedGrade' => $gradeLevel,
            'sort' => $sort,
            'sortOptions' => self::SORT_OPTIONS,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'summary' => $summary,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Classroom::class);

        return view('admin.classrooms.form', [
            'classroom' => new Classroom,
        ]);
    }

    public function store(ClassroomRequest $request): RedirectResponse
    {
        Gate::authorize('create', Classroom::class);

        Classroom::query()->create($request->validated());

        return redirect()
            ->route('admin.classrooms.index')
            ->with('success', 'Data kelas berhasil ditambahkan.');
    }

    public function edit(Classroom $classroom): View
    {
        Gate::authorize('update', $classroom);

        return view('admin.classrooms.form', [
            'classroom' => $classroom,
        ]);
    }

    public function update(ClassroomRequest $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('update', $classroom);

        $classroom->update($request->validated());

        return redirect()
            ->route('admin.classrooms.index')
            ->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        Gate::authorize('delete', $classroom);

        if ($classroom->voters()->exists()) {
            return redirect()
                ->route('admin.classrooms.index')
                ->with('error', "Kelas \"{$classroom->name}\" tidak dapat dihapus karena masih memiliki data DPT.");
        }

        $classroom->delete();

        return redirect()
            ->route('admin.classrooms.index')
            ->with('success', 'Data kelas berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        Gate::authorize('admin-only');

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:classrooms,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $deletedCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use ($ids, &$deletedCount, &$skippedCount): void {
            $classrooms = Classroom::query()
                ->withCount('voters')
                ->whereIn('id', $ids)
                ->get();

            $deletableIds = [];
            foreach ($classrooms as $classroom) {
                if ($classroom->voters_count > 0) {
                    $skippedCount++;
                } else {
                    $deletableIds[] = $classroom->id;
                }
            }

            if (! empty($deletableIds)) {
                $deletedCount = Classroom::query()->whereIn('id', $deletableIds)->delete();
            }
        });

        if ($deletedCount === 0 && $skippedCount > 0) {
            return redirect()
                ->back()
                ->with('error', "{$skippedCount} kelas yang dipilih tidak dapat dihapus karena masih memiliki data DPT.");
        }

        $message = "{$deletedCount} data kelas berhasil dihapus.";
        if ($skippedCount > 0) {
            $message .= " ({$skippedCount} kelas dilewati karena masih memiliki data DPT.)";
        }

        return redirect()->back()->with('success', $message);
    }
}
