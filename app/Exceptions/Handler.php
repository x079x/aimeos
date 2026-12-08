<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Unknown or suspended store codes: a friendly 404 instead of an Aimeos 500.
        $this->renderable(function (\Aimeos\MShop\Exception $e, $request) {
            if (!$request->expectsJson() && $e->getCode() === 404 && $request->route('site') !== null) {
                return response()->view('mawkeb.store-unavailable', [], 404);
            }
        });
        // Not-found lookups (unknown store or product URL) are expected traffic, not errors.
        $this->reportable(fn (\Aimeos\MShop\Exception $e) => $e->getCode() === 404 && !config('app.debug') ? false : null);
    }
}
