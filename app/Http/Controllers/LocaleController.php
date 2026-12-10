<?php

namespace App\Http\Controllers;

class LocaleController extends Controller
{
    public function switch(string $locale)
    {
        abort_unless(in_array($locale, ['bn', 'en'], true), 404);
        session(['locale' => $locale]);
        if ($u = auth()->user()) {
            $u->forceFill(['locale' => $locale])->saveQuietly();
        }
        return back();
    }
}
