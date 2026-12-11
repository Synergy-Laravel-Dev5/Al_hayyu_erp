<?php

namespace App\Http\Controllers\AppPanel;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\Tutorial;
use Illuminate\Http\Request;

class TutorialController extends Controller
{
    public function index()
    {
        $tutorials = Tutorial::latest()->get();
        return view('app_panel.tutorial.index', compact('tutorials'));
    }

    public function create()
    {
        return view('app_panel.tutorial.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'video_url'   => 'nullable|string|max:255',
            'video_file'  => 'nullable|file|mimes:mp4,mov,avi,mkv|max:102400',
            'thumbnail'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'category'    => 'nullable|string|max:255',
            'is_featured' => 'nullable|boolean',
            'status'      => 'required|in:active,inactive',
        ]);

        $data['is_featured'] = $request->boolean('is_featured');

        $uploadDir = public_path('uploads/tutorials');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        if ($request->hasFile('video_file')) {
            $file = $request->file('video_file');
            $filename = time() . '_vid_' . $file->getClientOriginalName();
            $file->move($uploadDir, $filename);
            $data['video_file'] = 'uploads/tutorials/' . $filename;
        }

        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $filename = time() . '_thumb_' . $file->getClientOriginalName();
            $file->move($uploadDir, $filename);
            $data['thumbnail'] = 'uploads/tutorials/' . $filename;
        }

        Tutorial::create($data);

        return redirect()->route('app.tutorial.index')->with('success', 'Tutorial created successfully.');
    }

    public function edit($id)
    {
        $tutorial = Tutorial::findOrFail($id);
        return view('app_panel.tutorial.edit', compact('tutorial'));
    }

    public function update(Request $request, $id)
    {
        $tutorial = Tutorial::findOrFail($id);

        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'video_url'   => 'nullable|string|max:255',
            'video_file'  => 'nullable|file|mimes:mp4,mov,avi,mkv|max:102400',
            'thumbnail'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'category'    => 'nullable|string|max:255',
            'is_featured' => 'nullable|boolean',
            'status'      => 'required|in:active,inactive',
        ]);

        $data['is_featured'] = $request->boolean('is_featured');

        $uploadDir = public_path('uploads/tutorials');
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        if ($request->hasFile('video_file')) {
            $file = $request->file('video_file');
            $filename = time() . '_vid_' . $file->getClientOriginalName();
            $file->move($uploadDir, $filename);
            $data['video_file'] = 'uploads/tutorials/' . $filename;
        }

        if ($request->hasFile('thumbnail')) {
            $file = $request->file('thumbnail');
            $filename = time() . '_thumb_' . $file->getClientOriginalName();
            $file->move($uploadDir, $filename);
            $data['thumbnail'] = 'uploads/tutorials/' . $filename;
        }

        $tutorial->update($data);

        return redirect()->route('app.tutorial.index')->with('success', 'Tutorial updated successfully.');
    }

    public function destroy($id)
    {
        Tutorial::findOrFail($id)->delete();
        return back()->with('success', 'Tutorial moved to trash.');
    }

    public function trash()
    {
        $tutorials = Tutorial::onlyTrashed()->latest()->get();
        return view('app_panel.tutorial.trash', compact('tutorials'));
    }

    public function restore($id)
    {
        Tutorial::onlyTrashed()->findOrFail($id)->restore();
        return back()->with('success', 'Tutorial restored successfully.');
    }
}
