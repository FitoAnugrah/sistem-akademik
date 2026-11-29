<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Models\AcademicPeriod;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Room;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminMasterDataController extends Controller
{
    /**
     * Store a new master data record for the specified resource type.
     */
    public function store(Request $request, string $resource): JsonResponse
    {
        return match ($resource) {
            'faculties' => $this->storeFaculty($request),
            'programs' => $this->storeProgram($request),
            'academic-periods' => $this->storeAcademicPeriod($request),
            'courses' => $this->storeCourse($request),
            'rooms' => $this->storeRoom($request),
            'course-classes' => $this->storeCourseClass($request),
            'schedules' => $this->storeSchedule($request),
            default => ApiResponse::error('Tipe master data tidak dikenal.', 404),
        };
    }

    /**
     * Update an existing master data record.
     */
    public function update(Request $request, string $resource, string $id): JsonResponse
    {
        return match ($resource) {
            'faculties' => $this->updateFaculty($request, $id),
            'programs' => $this->updateProgram($request, $id),
            'academic-periods' => $this->updateAcademicPeriod($request, $id),
            'courses' => $this->updateCourse($request, $id),
            'rooms' => $this->updateRoom($request, $id),
            'course-classes' => $this->updateCourseClass($request, $id),
            'schedules' => $this->updateSchedule($request, $id),
            default => ApiResponse::error('Tipe master data tidak dikenal.', 404),
        };
    }

    /**
     * Delete a master data record.
     */
    public function destroy(string $resource, string $id): JsonResponse
    {
        $modelClass = match ($resource) {
            'faculties' => Faculty::class,
            'programs' => Program::class,
            'academic-periods' => AcademicPeriod::class,
            'courses' => Course::class,
            'rooms' => Room::class,
            'course-classes' => CourseClass::class,
            'schedules' => Schedule::class,
            default => null,
        };

        if (!$modelClass) {
            return ApiResponse::error('Tipe master data tidak dikenal.', 404);
        }

        $record = $modelClass::findOrFail($id);
        $record->delete();

        return ApiResponse::success(null, 'Data berhasil dihapus.');
    }

    private function storeFaculty(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:faculties,code'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        return ApiResponse::success(Faculty::create($data), 'Fakultas berhasil ditambahkan.', 201);
    }

    private function updateFaculty(Request $request, string $id): JsonResponse
    {
        $faculty = Faculty::findOrFail($id);
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('faculties', 'code')->ignore($faculty->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);
        $faculty->update($data);
        return ApiResponse::success($faculty, 'Fakultas berhasil diperbarui.');
    }

    private function storeProgram(Request $request): JsonResponse
    {
        $data = $request->validate([
            'faculty_id' => ['required', 'uuid', 'exists:faculties,id'],
            'code' => ['required', 'string', 'max:20', 'unique:programs,code'],
            'name' => ['required', 'string', 'max:255'],
            'degree' => ['required', 'string', 'max:10'],
            'max_credits_per_term' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);
        $data['max_credits_per_term'] = $data['max_credits_per_term'] ?? 24;
        return ApiResponse::success(Program::create($data)->load('faculty'), 'Program studi berhasil ditambahkan.', 201);
    }

    private function updateProgram(Request $request, string $id): JsonResponse
    {
        $program = Program::findOrFail($id);
        $data = $request->validate([
            'faculty_id' => ['sometimes', 'required', 'uuid', 'exists:faculties,id'],
            'code' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('programs', 'code')->ignore($program->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'degree' => ['sometimes', 'required', 'string', 'max:10'],
            'max_credits_per_term' => ['sometimes', 'integer', 'min:1', 'max:30'],
        ]);
        $program->update($data);
        return ApiResponse::success($program->load('faculty'), 'Program studi berhasil diperbarui.');
    }

    private function storeAcademicPeriod(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:academic_periods,code'],
            'name' => ['required', 'string', 'max:255'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'term' => ['required', Rule::in(['ganjil', 'genap', 'pendek'])],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'status' => ['required', Rule::in(['draft', 'active', 'closed'])],
        ]);
        if ($data['status'] === 'active') {
            AcademicPeriod::where('status', 'active')->update(['status' => 'closed']);
        }
        return ApiResponse::success(AcademicPeriod::create($data), 'Periode akademik berhasil ditambahkan.', 201);
    }

    private function updateAcademicPeriod(Request $request, string $id): JsonResponse
    {
        $period = AcademicPeriod::findOrFail($id);
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('academic_periods', 'code')->ignore($period->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'year' => ['sometimes', 'required', 'integer', 'min:2000', 'max:2100'],
            'term' => ['sometimes', 'required', Rule::in(['ganjil', 'genap', 'pendek'])],
            'starts_at' => ['sometimes', 'required', 'date'],
            'ends_at' => ['sometimes', 'required', 'date'],
            'status' => ['sometimes', 'required', Rule::in(['draft', 'active', 'closed'])],
        ]);
        if (($data['status'] ?? null) === 'active') {
            AcademicPeriod::where('id', '!=', $period->id)->where('status', 'active')->update(['status' => 'closed']);
        }
        $period->update($data);
        return ApiResponse::success($period, 'Periode akademik berhasil diperbarui.');
    }

    private function storeCourse(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:courses,code'],
            'name' => ['required', 'string', 'max:255'],
            'credits' => ['required', 'integer', 'min:1', 'max:12'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $data['is_active'] ?? true;
        return ApiResponse::success(Course::create($data), 'Mata kuliah berhasil ditambahkan.', 201);
    }

    private function updateCourse(Request $request, string $id): JsonResponse
    {
        $course = Course::findOrFail($id);
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('courses', 'code')->ignore($course->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'credits' => ['sometimes', 'required', 'integer', 'min:1', 'max:12'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $course->update($data);
        return ApiResponse::success($course, 'Mata kuliah berhasil diperbarui.');
    }

    private function storeRoom(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:rooms,code'],
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'building' => ['nullable', 'string', 'max:100'],
        ]);
        return ApiResponse::success(Room::create($data), 'Ruangan berhasil ditambahkan.', 201);
    }

    private function updateRoom(Request $request, string $id): JsonResponse
    {
        $room = Room::findOrFail($id);
        $data = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('rooms', 'code')->ignore($room->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1', 'max:1000'],
            'building' => ['nullable', 'string', 'max:100'],
        ]);
        $room->update($data);
        return ApiResponse::success($room, 'Ruangan berhasil diperbarui.');
    }

    private function storeCourseClass(Request $request): JsonResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'uuid', 'exists:courses,id'],
            'academic_period_id' => ['required', 'uuid', 'exists:academic_periods,id'],
            'lecturer_id' => ['required', 'uuid', 'exists:lecturers,id'],
            'class_code' => ['required', 'string', 'max:20'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['nullable', Rule::in(['open', 'closed', 'cancelled'])],
        ]);
        $data['status'] = $data['status'] ?? 'open';
        $data['enrolled_count'] = 0;
        $data['reserved_count'] = 0;

        $class = CourseClass::create($data)->load(['course', 'academicPeriod', 'lecturer']);
        return ApiResponse::success($class, 'Kelas perkuliahan berhasil ditambahkan.', 201);
    }

    private function updateCourseClass(Request $request, string $id): JsonResponse
    {
        $class = CourseClass::findOrFail($id);
        $data = $request->validate([
            'course_id' => ['sometimes', 'required', 'uuid', 'exists:courses,id'],
            'academic_period_id' => ['sometimes', 'required', 'uuid', 'exists:academic_periods,id'],
            'lecturer_id' => ['sometimes', 'required', 'uuid', 'exists:lecturers,id'],
            'class_code' => ['sometimes', 'required', 'string', 'max:20'],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1', 'max:500'],
            'status' => ['sometimes', Rule::in(['open', 'closed', 'cancelled'])],
        ]);
        $class->update($data);
        return ApiResponse::success($class->load(['course', 'academicPeriod', 'lecturer']), 'Kelas perkuliahan berhasil diperbarui.');
    }

    private function storeSchedule(Request $request): JsonResponse
    {
        $data = $request->validate([
            'course_class_id' => ['required', 'uuid', 'exists:course_classes,id'],
            'room_id' => ['required', 'uuid', 'exists:rooms,id'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
        ]);
        $data['starts_at'] .= ':00';
        $data['ends_at'] .= ':00';
        return ApiResponse::success(Schedule::create($data)->load(['courseClass.course', 'room']), 'Jadwal berhasil ditambahkan.', 201);
    }

    private function updateSchedule(Request $request, string $id): JsonResponse
    {
        $schedule = Schedule::findOrFail($id);
        $data = $request->validate([
            'course_class_id' => ['sometimes', 'required', 'uuid', 'exists:course_classes,id'],
            'room_id' => ['sometimes', 'required', 'uuid', 'exists:rooms,id'],
            'day_of_week' => ['sometimes', 'required', 'integer', 'min:1', 'max:7'],
            'starts_at' => ['sometimes', 'required', 'string'],
            'ends_at' => ['sometimes', 'required', 'string'],
        ]);
        $schedule->update($data);
        return ApiResponse::success($schedule->load(['courseClass.course', 'room']), 'Jadwal berhasil diperbarui.');
    }
}
