<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    /**
     * Get Terms & Conditions content.
     */
    public function termsAndConditions()
    {
        $page = Page::where('slug', 'terms-and-conditions')
            ->orWhere('slug', 'terms')
            ->first();

        return response()->json([
            'success' => true,
            'title'   => $page ? $page->title : 'Terms & Conditions',
            'content' => $page ? $page->content : '<p>Default Terms and Conditions for Al-Afuw Munazzam.</p>',
            'page'    => $page,
            'data'    => $page,
        ]);
    }

    /**
     * Get Privacy Policy content.
     */
    public function privacyPolicy()
    {
        $page = Page::where('slug', 'privacy-policy')
            ->orWhere('slug', 'privacy')
            ->first();

        return response()->json([
            'success' => true,
            'title'   => $page ? $page->title : 'Privacy Policy',
            'content' => $page ? $page->content : '<p>Default Privacy Policy for Al-Afuw Munazzam.</p>',
            'page'    => $page,
            'data'    => $page,
        ]);
    }
}
