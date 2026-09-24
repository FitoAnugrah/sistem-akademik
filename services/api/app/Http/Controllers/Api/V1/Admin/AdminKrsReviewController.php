<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Requests\Krs\RejectKrsRequest;
use App\Http\Resources\Krs\KrsReviewResource;
use App\Models\Krs;
use App\Services\Academic\KrsWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminKrsReviewController extends Controller
{
    public function __construct(
        protected KrsWorkflowService $workflowService
    ) {}

    /**
     * Authorize admin access for KRS management.
     */
    protected function authorizeAdmin(Request $request): void
    {
        if (!$request->user()?->hasAnyRole(['academic_admin', 'super_admin'])) {
            throw new \App\Exceptions\UnauthorizedAdvisorException(
                userId: (string) $request->user()?->id,
                studentId: '',
                message: 'Hanya administrator akademik atau super admin yang berwenang mengakses data ini.'
            );
        }
    }

    /**
     * List KRS submissions for administrative review.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $query = Krs::with([
            'student.program.faculty',
            'academicPeriod',
            'approvedBy',
            'krsItems.courseClass.course',
            'krsItems.courseClass.lecturer.user',
            'krsItems.courseClass.schedules.room',
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('academic_period_id')) {
            $query->where('academic_period_id', $request->query('academic_period_id'));
        }

        if ($request->filled('program_id')) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('program_id', $request->query('program_id'));
            });
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->whereHas('student', function ($q) use ($search) {
                $q->where('nim', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%");
            });
        }

        $submissions = $query->orderByDesc('submitted_at')
            ->orderByDesc('created_at')
            ->paginate($request->query('per_page', 15));

        return ApiResponse::success(
            KrsReviewResource::collection($submissions)->response()->getData(true),
            'Daftar peninjauan KRS berhasil diambil.'
        );
    }

    /**
     * Show detail of a single KRS submission.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $this->authorizeAdmin($request);

        $krs = Krs::with([
            'student.program.faculty',
            'academicPeriod',
            'approvedBy',
            'krsItems.courseClass.course',
            'krsItems.courseClass.lecturer.user',
            'krsItems.courseClass.schedules.room',
        ])->findOrFail($id);

        return ApiResponse::success(
            new KrsReviewResource($krs),
            'Detail peninjauan KRS berhasil diambil.'
        );
    }

    /**
     * Approve a submitted KRS.
     */
    public function approve(Request $request, string $id): JsonResponse
    {
        $this->authorizeAdmin($request);

        $krs = Krs::findOrFail($id);
        $approved = $this->workflowService->approve($request->user(), $krs);
        $approved->load([
            'student.program.faculty',
            'academicPeriod',
            'approvedBy',
            'krsItems.courseClass.course',
            'krsItems.courseClass.lecturer.user',
            'krsItems.courseClass.schedules.room',
        ]);

        return ApiResponse::success(
            new KrsReviewResource($approved),
            'KRS berhasil disetujui.'
        );
    }

    /**
     * Reject a submitted KRS with mandatory reason.
     */
    public function reject(RejectKrsRequest $request, string $id): JsonResponse
    {
        $this->authorizeAdmin($request);

        $krs = Krs::findOrFail($id);
        $rejected = $this->workflowService->reject(
            $request->user(),
            $krs,
            $request->validated('reason')
        );
        $rejected->load([
            'student.program.faculty',
            'academicPeriod',
            'approvedBy',
            'krsItems.courseClass.course',
            'krsItems.courseClass.lecturer.user',
            'krsItems.courseClass.schedules.room',
        ]);

        return ApiResponse::success(
            new KrsReviewResource($rejected),
            'KRS berhasil ditolak dengan catatan evaluasi.'
        );
    }
}
