<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;
use Laravel\Passport\Scope;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePassport();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Set here, not in bootstrap/app.php, so it reads config and survives config:cache.
        TrustProxies::at((string) config('app.trusted_proxies'));

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * OAuth for the MCP server: Inertia consent screen and short-lived tokens.
     */
    protected function configurePassport(): void
    {
        Passport::authorizationView(fn (array $parameters): SymfonyResponse => $this->authorizationPage(
            $parameters['client'],
            $parameters['scopes'],
            $parameters['request'],
            $parameters['authToken'],
        ));

        Passport::tokensExpireIn(now()->addDay());
        Passport::refreshTokensExpireIn(now()->addDays(30));
    }

    /**
     * Shows where the code will be sent so a client posing as something else is noticeable.
     *
     * @param  array<Scope>  $scopes
     */
    private function authorizationPage(Client $client, array $scopes, Request $request, string $authToken): SymfonyResponse
    {
        // Passport only lets redirect_uri be omitted when the client has a single registered one.
        $redirectUri = $request->string('redirect_uri')->value() ?: ($client->redirect_uris[0] ?? '');

        return Inertia::render('auth/oauth-authorize', [
            'client' => ['id' => $client->getKey(), 'name' => $client->name],
            'scopes' => array_values(array_map(fn (Scope $scope) => ['id' => $scope->id, 'description' => $scope->description], $scopes)),
            'redirectHost' => parse_url($redirectUri, PHP_URL_HOST) ?: null,
            'authToken' => $authToken,
            'state' => $request->query('state'),
            'csrfToken' => csrf_token(),
            'approveUrl' => route('passport.authorizations.approve'),
        ])->toResponse($request);
    }
}
