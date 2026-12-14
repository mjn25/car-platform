<?php

use App\Modules\Admin\AdminServiceProvider;
use App\Modules\Ads\AdsServiceProvider;
use App\Modules\Blog\BlogServiceProvider;
use App\Modules\Core\CoreServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\Packages\PackagesServiceProvider;
use App\Modules\Stats\StatsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AdsServiceProvider::class,
    BlogServiceProvider::class,
    CoreServiceProvider::class,
    IdentityServiceProvider::class,
    AdminServiceProvider::class,
    PackagesServiceProvider::class,
    StatsServiceProvider::class,
];
