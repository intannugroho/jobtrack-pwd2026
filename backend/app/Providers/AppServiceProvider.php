<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Tymon\JWTAuth\Http\Parser\AuthHeaders;
use Tymon\JWTAuth\Http\Parser\Parser;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->app->booted(function (): void {
            /** @var Parser $parser */
            $parser = $this->app->make('tymon.jwt.parser');

            $parser->setChain([
                new AuthHeaders,
            ]);
        });
    }
}
