<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function editTerms()
    {
        $page = Page::firstOrCreate(
            ['slug' => 'terms-and-conditions'],
            [
                'title'   => 'Terms and Conditions',
                'content' => '<h2>Terms and Conditions</h2><p>Content goes here...</p>',
            ]
        );
        return view('app_panel.page.terms', compact('page'));
    }

    public function updateTerms(Request $request)
    {
        $request->validate([
            'content' => 'required|string',
        ]);

        $page = Page::where('slug', 'terms-and-conditions')->firstOrFail();
        $page->content = $request->content;
        $page->save();

        return redirect()->back()->with('success', 'Terms & Conditions updated successfully.');
    }

    public function editPrivacy()
    {
        $page = Page::firstOrCreate(
            ['slug' => 'privacy-policy'],
            [
                'title'   => 'Privacy Policy',
                'content' => '<h2>Privacy Policy</h2><p>Content goes here...</p>',
            ]
        );
        return view('app_panel.page.privacy', compact('page'));
    }

    public function updatePrivacy(Request $request)
    {
        $request->validate([
            'content' => 'required|string',
        ]);

        $page = Page::where('slug', 'privacy-policy')->firstOrFail();
        $page->content = $request->content;
        $page->save();

        return redirect()->back()->with('success', 'Privacy Policy updated successfully.');
    }

    public function termsAndConditions()
    {
        $page = Page::where('slug', 'terms-and-conditions')->first();
        return response()->json([
            'status' => true,
            'data'   => $page,
        ]);
    }

    public function privacyPolicy()
    {
        $page = Page::where('slug', 'privacy-policy')->first();
        return response()->json([
            'status' => true,
            'data'   => $page,
        ]);
    }
}
