<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\LegalPage;
use App\Support\PublicSite;
use Illuminate\Support\HtmlString;
use Illuminate\View\View;

class PageController extends Controller
{
    public function howItWorks(): View
    {
        return view('public.pages.how-it-works');
    }

    public function pricing(): View
    {
        return view('public.pages.pricing');
    }

    public function about(): View
    {
        return view('public.pages.about', ['cities' => PublicSite::cities()]);
    }

    public function contact(): View
    {
        return view('public.pages.contact');
    }

    public function becomeAPro(): View
    {
        return view('public.pages.become-a-pro');
    }

    /**
     * Legal pages (privacy policy, terms). The text is NOT written by the app:
     * the owner drops lawyer-approved HTML into resources/legal, one file per
     * language ({page}.ar.html, {page}.fr.html, {page}.en.html) and/or a
     * language-neutral {page}.html (see App\Support\LegalPage and
     * resources/legal/README.md). Until a file exists the URL answers 404 and
     * the footer hides the link.
     */
    public function legal(string $page): View
    {
        $locale = app()->getLocale();
        $resolved = LegalPage::resolve($page, $locale);

        abort_if($resolved === null, 404);

        return view('public.pages.legal', [
            'title' => match ($page) {
                'privacy' => 'Privacy policy',
                'delete-account' => 'Delete your account',
                default => 'Terms of service',
            },
            'content' => new HtmlString((string) file_get_contents($resolved['path'])),
            // Set only when the text is in another language than the page, so it is marked up as such.
            'contentLocale' => $resolved['locale'] !== null && $resolved['locale'] !== $locale ? $resolved['locale'] : null,
        ]);
    }
}
