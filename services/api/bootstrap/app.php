<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->statefulApi();
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(function ($request, $throwable) {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (\App\Exceptions\KrsValidationException $e) {
            $code = $e->result->code;
            $status = match ($code) {
                'STUDENT_NOT_FOUND', 'CLASS_NOT_AVAILABLE' => 404,
                'UNAUTHORIZED_ADVISOR' => 403,
                'KRS_STATUS_CONFLICT' => 409,
                default => 422,
            };

            return response()->json([
                'success' => false,
                'message' => $e->result->message,
                'error' => [
                    'code' => $e->result->code,
                    'message' => $e->result->message,
                    'details' => $e->result->details,
                ],
                'errors' => [
                    $e->result->code => [$e->result->message],
                ],
            ], $status);
        });

        $exceptions->render(function (\App\Exceptions\KrsStatusConflictException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => [
                    'code' => 'KRS_STATUS_CONFLICT',
                    'message' => $e->getMessage(),
                    'details' => [
                        'current_status' => $e->currentStatus,
                        'attempted_action' => $e->attemptedAction,
                    ],
                ],
            ], 409);
        });

        $exceptions->render(function (\App\Exceptions\UnauthorizedAdvisorException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => [
                    'code' => $e->errorCode,
                    'message' => $e->getMessage(),
                    'details' => [
                        'user_id' => $e->userId,
                        'student_id' => $e->studentId,
                    ],
                ],
            ], $e->statusCode);
        });

        $exceptions->render(function (\App\Exceptions\UnauthorizedLecturerException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => [
                    'code' => $e->errorCode,
                    'message' => $e->getMessage(),
                    'details' => [
                        'user_id' => $e->userId,
                        'course_class_id' => $e->courseClassId,
                    ],
                ],
            ], $e->statusCode);
        });

        $exceptions->render(function (\App\Exceptions\GradeValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => [
                    'code' => $e->errorCode,
                    'message' => $e->getMessage(),
                    'details' => $e->details,
                ],
                'errors' => [
                    $e->errorCode => [$e->getMessage()],
                ],
            ], $e->statusCode);
        });

        $exceptions->render(function (\App\Exceptions\GradeStatusConflictException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => [
                    'code' => $e->errorCode,
                    'message' => $e->getMessage(),
                    'details' => [
                        'current_status' => $e->currentStatus,
                        'attempted_action' => $e->attemptedAction,
                    ],
                ],
            ], $e->statusCode);
        });
    })->create();
