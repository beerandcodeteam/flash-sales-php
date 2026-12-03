<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

use function Illuminate\Support\php_binary;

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
        $this->configureDevServer();
    }

    /**
     * Run the "composer run dev" server as the bare PHP built-in server bound to APP_URL.
     *
     * "artisan serve" funnels every worker's access log through a single parent
     * process that only drains the pipe every 500ms; under a benchmark burst the
     * workers block on that pipe and the listen backlog overflows. Running the
     * built-in server directly keeps PHP_CLI_SERVER_WORKERS fully concurrent.
     */
    protected function configureDevServer(): void
    {
        DevCommands::register($this->devServerCommand(), 'server');
    }

    /**
     * Build the shell command that starts the PHP built-in server for the dev environment.
     */
    protected function devServerCommand(): string
    {
        $appUrl = parse_url((string) config('app.url'));

        $address = ($appUrl['host'] ?? '127.0.0.1').':'.($appUrl['port'] ?? 8000);

        return sprintf(
            'cd %s && %s -S %s %s',
            escapeshellarg(public_path()),
            escapeshellarg(php_binary()),
            escapeshellarg($address),
            escapeshellarg(base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')),
        );
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        JsonResource::withoutWrapping();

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
}
