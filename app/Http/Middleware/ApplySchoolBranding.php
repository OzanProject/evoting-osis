<?php

namespace App\Http\Middleware;

use App\Models\SchoolSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApplySchoolBranding
{
    public function handle(Request $request, Closure $next): Response
    {
        $school = null;

        try {
            if (Schema::hasTable('school_settings')) {
                $school = SchoolSetting::current();
            }
        } catch (Throwable) {
            $school = null;
        }

        $faviconUrl = $school?->logoUrl();
        $faviconMime = $school?->faviconMimeType() ?? 'image/png';

        View::share('schoolSetting', $school);
        View::share('faviconUrl', $faviconUrl);
        View::share('faviconMime', $faviconMime);

        if ($school !== null) {
            $shortName = Str::limit($school->name, 22);

            config([
                'adminlte.title' => 'E-Voting OSIS — '.$school->name,
                'adminlte.title_postfix' => ' | '.$school->name,
                'adminlte.logo' => '<b>'.e($shortName).'</b>',
                'adminlte.logo_img_alt' => $school->name,
                'adminlte.logo_img_class' => 'brand-image rounded shadow-sm',
            ]);

            $logoAssetPath = $school->logoAssetPath();

            if ($logoAssetPath !== null) {
                config([
                    'adminlte.logo_img' => $logoAssetPath,
                    'adminlte.auth_logo.enabled' => true,
                    'adminlte.auth_logo.img.path' => $logoAssetPath,
                    'adminlte.auth_logo.img.alt' => 'Logo '.$school->name,
                    'adminlte.auth_logo.img.class' => 'me-2 rounded shadow-sm',
                    'adminlte.auth_logo.img.width' => 54,
                    'adminlte.auth_logo.img.height' => 54,
                    'adminlte.preloader.img.path' => $logoAssetPath,
                    'adminlte.preloader.img.alt' => 'Logo '.$school->name,
                    'adminlte.preloader.img.width' => 72,
                    'adminlte.preloader.img.height' => 72,
                ]);
            } else {
                config([
                    'adminlte.preloader.enabled' => false,
                ]);
            }
        }

        return $next($request);
    }
}
