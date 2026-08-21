<?php

use App\Http\Middleware\SetTeamUrlDefaults;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\ViewException;
use App\Http\Middleware\EnsureEmployeeIsActive;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\BlockWaiterAdvancedSecurity;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
        $middleware->redirectGuestsTo(function (Request $request): string {
            return $request->is('*/mesero') || $request->is('*/mesero/*')
                ? '/mesero/login'
                : '/login';
        });
        $middleware->encryptCookies(except: [
            'restaurante_demo_cash_terminal',
        ]);
        $middleware->web(append: [
            SecurityHeaders::class,
            SetTeamUrlDefaults::class,
            BlockWaiterAdvancedSecurity::class,
        ]);
        $middleware->alias([
            'employee.active' => EnsureEmployeeIsActive::class,
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'No autenticado.',
                ], 401);
            }

            if ($request->routeIs('login') || $request->routeIs('login.store')) {
                return null;
            }

            $loginPath = $request->is('*/mesero') || $request->is('*/mesero/*')
                ? '/mesero/login'
                : '/login';

            return redirect()->guest($loginPath)
                ->with('status', 'Tu sesion vencio o no esta activa. Inicia sesion para continuar.');
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => $exception->getMessage() ?: 'No tienes permiso para realizar esta accion.',
                ], 403);
            }

            return response()->view('errors.403', [
                'message' => $exception->getMessage() ?: 'No tienes permiso para entrar a esta pantalla.',
            ], 403);
        });

        $exceptions->render(function (TokenMismatchException $exception, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'La sesion vencio. Recarga la pantalla e inicia sesion nuevamente.',
                ], 419);
            }

            return response()->view('errors.session-expired', [], 419);
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return null;
            }

            if ($exception->getStatusCode() === 403) {
                return response()->view('errors.403', [
                    'message' => $exception->getMessage() ?: 'No tienes permiso para entrar a esta pantalla.',
                ], 403);
            }

            if ($exception->getStatusCode() === 419) {
                return response()->view('errors.session-expired', [], 419);
            }

            return null;
        });

        $exceptions->render(function (ValidationException $exception, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return null;
            }

            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator?->errors()->first() ?: 'Revisa la informacion capturada.');
        });

        $exceptions->render(function (Throwable $exception, Request $request) {
            if (
                $request->expectsJson()
                || $request->is('api/*')
                || $exception instanceof HttpResponseException
                || $exception instanceof AuthenticationException
                || $exception instanceof AuthorizationException
                || $exception instanceof ValidationException
                || $exception instanceof TokenMismatchException
                || $exception instanceof HttpExceptionInterface
            ) {
                return null;
            }

            Log::error('Error interno controlado', [
                'message' => $exception->getMessage(),
                'url' => $request->fullUrl(),
                'user_id' => $request->user()?->id,
            ]);

            if ($exception instanceof ViewException) {
                return response(
                    'Ocurrio un problema al mostrar la pantalla. Vuelve al login o recarga la aplicacion.',
                    Response::HTTP_INTERNAL_SERVER_ERROR
                );
            }

            return response()->view('errors.500', [], Response::HTTP_INTERNAL_SERVER_ERROR);
        });
    })->create();
