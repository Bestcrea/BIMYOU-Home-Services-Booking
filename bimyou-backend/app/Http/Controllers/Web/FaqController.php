<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\Faq;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function __invoke(): View
    {
        return view('public.pages.faq', [
            'groups' => Faq::groups(),
            'jsonLd' => Faq::jsonLd(),
        ]);
    }
}
