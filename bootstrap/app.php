<?php

use Illuminate\Http\Request;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\EnsurePhoneNumber;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))

    /*
    |--------------------------------------------------------------------------
    | Application Routing
    |--------------------------------------------------------------------------
    */

    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    /*
    |--------------------------------------------------------------------------
    | Console Commands
    |--------------------------------------------------------------------------
    */

    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])

    /*
    |--------------------------------------------------------------------------
    | Middleware Configuration
    |--------------------------------------------------------------------------
    */

    ->withMiddleware(function (Middleware $middleware) {

        /*
        |--------------------------------------------------------------------------
        | Middleware Aliases
        |--------------------------------------------------------------------------
        */

        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'role'  => RoleMiddleware::class,
            'phone.required' => EnsurePhoneNumber::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Guest Redirects
        |--------------------------------------------------------------------------
        |
        | Guests visiting the admin portal are redirected to admin login.
        | Guests visiting the agent portal are redirected to agent login.
        | Other guests are redirected to the customer login page.
        |
        */

        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('admin', 'admin/*')
                ? route('admin.login')
                : (
                    $request->is('agent', 'agent/*')
                        ? route('agent.register')
                        : route('login')
                )
        );

        /*
        |--------------------------------------------------------------------------
        | Paystack Webhook CSRF Exception
        |--------------------------------------------------------------------------
        |

        
        | Paystack sends webhook requests directly to the application.
        | Its signature is verified separately in the webhook controller.
        |
        */

        $middleware->validateCsrfTokens(
            except: [
                'webhooks/paystack',
            ]
        );
    })

    /*
    |--------------------------------------------------------------------------
    | Exception Configuration
    |--------------------------------------------------------------------------
    */

    ->withExceptions(function (Exceptions $exceptions) {
        //
    })

    ->create();
