<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Models\Lecturer;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    private const ASSIGNABLE_ROLES = ['student', 'lecturer', 'finance'];

    /**
     * List all users with role and profile details.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['roles', 'student.program', 'lecturer'])->latest();

        if ($request->filled('role')) {
            $role = $request->query('role');
            $query->whereHas('roles', fn($q) => $q->where('name', $role));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('search')) {
            $search = strtolower((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(email) LIKE ?', ["%{$search}%"])
                  ->orWhereHas('student', fn($sq) => $sq->whereRaw('LOWER(nim) LIKE ?', ["%{$search}%"]))
                  ->orWhereHas('lecturer', fn($lq) => $lq->whereRaw('LOWER(lecturer_number) LIKE ?', ["%{$search}%"]));
            });
        }

        $perPage = min(max((int) $request->query('per_page', 25), 1), 100);
        $paginated = $query->paginate($perPage);

        $items = collect($paginated->items())->map(fn(User $u) => $this->formatUser($u));

        return ApiResponse::success(
            $items,
            'Daftar pengguna berhasil dimuat.',
            200,
            [
                'total' => $paginated->total(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
            ]
        );
    }

    /**
     * Create a new user (student, lecturer, or finance).
     * Strictly enforces that only 1 superadmin can exist in the system.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'role' => ['required', 'string', Rule::in(self::ASSIGNABLE_ROLES)],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive'])],
            // Student fields
            'nim' => ['required_if:role,student', 'nullable', 'string', 'max:50', 'unique:students,nim'],
            'program_id' => ['required_if:role,student', 'nullable', 'uuid', 'exists:programs,id'],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'entry_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'current_semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'academic_status' => ['nullable', Rule::in(Student::ALLOWED_STATUSES)],
            // Lecturer fields
            'lecturer_number' => ['required_if:role,lecturer', 'nullable', 'string', 'max:50', 'unique:lecturers,lecturer_number'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $role = Role::firstOrCreate(['name' => $validated['role']]);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'status' => $validated['status'] ?? 'active',
            ]);
            $user->roles()->sync([$role->id]);

            if ($validated['role'] === 'student') {
                Student::create([
                    'user_id' => $user->id,
                    'program_id' => $validated['program_id'],
                    'nim' => $validated['nim'],
                    'full_name' => $validated['name'],
                    'gender' => $validated['gender'] ?? 'L',
                    'phone' => $validated['phone'] ?? null,
                    'entry_year' => $validated['entry_year'] ?? (int) date('Y'),
                    'current_semester' => $validated['current_semester'] ?? 1,
                    'academic_status' => $validated['academic_status'] ?? Student::STATUS_ACTIVE,
                ]);
            } elseif ($validated['role'] === 'lecturer') {
                Lecturer::create([
                    'user_id' => $user->id,
                    'lecturer_number' => $validated['lecturer_number'],
                    'full_name' => $validated['name'],
                    'phone' => $validated['phone'] ?? null,
                ]);
            }

            return $user->load(['roles', 'student.program', 'lecturer']);
        });

        return ApiResponse::success($this->formatUser($user), 'Pengguna berhasil dibuat.', 201);
    }

    /**
     * Update an existing user and linked profile.
     * Prevents modifying superadmin role or deactivating the sole superadmin.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $user = User::with(['roles', 'student', 'lecturer'])->findOrFail($id);
        $isTargetSuperadmin = $user->hasRole('superadmin');

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'status' => ['sometimes', 'required', Rule::in(['active', 'inactive'])],
            'role' => ['sometimes', 'string', Rule::in(self::ASSIGNABLE_ROLES)],
            // Student fields
            'nim' => ['sometimes', 'string', 'max:50', Rule::unique('students', 'nim')->ignore($user->student?->id)],
            'program_id' => ['sometimes', 'uuid', 'exists:programs,id'],
            'current_semester' => ['sometimes', 'integer', 'min:1', 'max:14'],
            'academic_status' => ['sometimes', Rule::in(Student::ALLOWED_STATUSES)],
            // Lecturer fields
            'lecturer_number' => ['sometimes', 'string', 'max:50', Rule::unique('lecturers', 'lecturer_number')->ignore($user->lecturer?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        if ($isTargetSuperadmin) {
            if (isset($validated['status']) && $validated['status'] !== 'active') {
                return ApiResponse::error('Akun Super Admin tunggal tidak dapat dinonaktifkan.', 422);
            }
            if (isset($validated['role'])) {
                return ApiResponse::error('Role Super Admin tunggal tidak dapat diubah.', 422);
            }
        }

        $updated = DB::transaction(function () use ($user, $validated, $isTargetSuperadmin) {
            $userUpdates = array_filter([
                'name' => $validated['name'] ?? null,
                'email' => $validated['email'] ?? null,
                'status' => $validated['status'] ?? null,
            ], fn($v) => $v !== null);

            if (!empty($validated['password'])) {
                $userUpdates['password'] = Hash::make($validated['password']);
            }

            if (!empty($userUpdates)) {
                $user->update($userUpdates);
            }

            if (!$isTargetSuperadmin && isset($validated['role'])) {
                $role = Role::firstOrCreate(['name' => $validated['role']]);
                $user->roles()->sync([$role->id]);
            }

            if ($user->student) {
                $studentUpdates = array_filter([
                    'full_name' => $validated['name'] ?? null,
                    'nim' => $validated['nim'] ?? null,
                    'program_id' => $validated['program_id'] ?? null,
                    'current_semester' => $validated['current_semester'] ?? null,
                    'academic_status' => $validated['academic_status'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                ], fn($v) => $v !== null);
                if (!empty($studentUpdates)) {
                    $user->student->update($studentUpdates);
                }
            }

            if ($user->lecturer) {
                $lecturerUpdates = array_filter([
                    'full_name' => $validated['name'] ?? null,
                    'lecturer_number' => $validated['lecturer_number'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                ], fn($v) => $v !== null);
                if (!empty($lecturerUpdates)) {
                    $user->lecturer->update($lecturerUpdates);
                }
            }

            return $user->fresh(['roles', 'student.program', 'lecturer']);
        });

        return ApiResponse::success($this->formatUser($updated), 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Delete a non-superadmin user.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = User::with('roles')->findOrFail($id);

        if ($user->hasRole('superadmin') || $user->id === $request->user()?->id) {
            return ApiResponse::error('Akun Super Admin tunggal tidak dapat dihapus.', 422);
        }

        $user->delete();

        return ApiResponse::success(null, 'Pengguna berhasil dihapus.');
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'status' => $user->status,
            'roles' => $user->roles->map(fn($r) => [
                'id' => $r->id,
                'name' => $r->name,
                'slug' => $r->name,
            ])->values(),
            'student' => $user->student ? [
                'id' => $user->student->id,
                'nim' => $user->student->nim,
                'program_id' => $user->student->program_id,
                'program_name' => $user->student->program?->name,
                'current_semester' => $user->student->current_semester,
                'academic_status' => $user->student->academic_status,
            ] : null,
            'lecturer' => $user->lecturer ? [
                'id' => $user->lecturer->id,
                'lecturer_number' => $user->lecturer->lecturer_number,
                'phone' => $user->lecturer->phone,
            ] : null,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}
