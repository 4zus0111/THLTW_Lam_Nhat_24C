<?php

use App\Exceptions\BusinessException;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureStatefulRequest;
use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'active' => EnsureAccountActive::class,
            'stateful' => EnsureStatefulRequest::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(BusinessException::class);

        $exceptions->render(fn (BusinessException $e, Request $request) => $request->is('api/*')
            ? ApiResponse::error($e->errorCode, $e->getMessage(), $e->status, details: $e->details)
            : null);

        $exceptions->render(fn (ValidationException $e, Request $request) => $request->is('api/*')
            ? ApiResponse::error('VALIDATION_ERROR', 'Dữ liệu không hợp lệ.', 422, $e->errors())
            : null);

        $exceptions->render(fn (AuthenticationException $e, Request $request) => $request->is('api/*')
            ? ApiResponse::error('UNAUTHENTICATED', 'Vui lòng đăng nhập để tiếp tục.', 401)
            : null);

        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $request->is('api/*')
            ? ApiResponse::error('NOT_FOUND', 'Không tìm thấy dữ liệu.', 404)
            : null);

        $exceptions->render(fn (ThrottleRequestsException $e, Request $request) => $request->is('api/*')
            ? ApiResponse::error('TOO_MANY_REQUESTS', 'Bạn thao tác quá nhanh. Vui lòng thử lại sau.', 429)
                ->withHeaders($e->getHeaders())
            : null);

        $exceptions->render(fn (HttpException $e, Request $request) => $request->is('api/*') && $e->getStatusCode() === 419
            ? ApiResponse::error('CSRF_MISMATCH', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.', 419)
            : null);
    })->create();
