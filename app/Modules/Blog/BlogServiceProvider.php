<?php

namespace App\Modules\Blog;

use Illuminate\Support\ServiceProvider;

/**
 * Module P (blog): the command registration. The model/query/service
 * layer is consumed directly by the admin controllers (module C pages)
 * and the PublicSite controller through BlogPublicQuery — no container
 * bindings are needed yet.
 */
final class BlogServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void {}
}
