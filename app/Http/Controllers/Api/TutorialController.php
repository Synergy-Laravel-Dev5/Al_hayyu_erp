<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppPanel\Tutorial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TutorialController extends Controller
{
    /**
     * Get all active Tutorials.
     */
    public function index(Request $request)
    {
        $query = Tutorial::where('status', 'active');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $tutorials = $query->latest()->get()->map(function ($t) {
            return $this->formatTutorial($t);
        });

        return response()->json([
            'success'   => true,
            'count'     => $tutorials->count(),
            'tutorials' => $tutorials,
            'data'      => $tutorials,
        ]);
    }

    /**
     * Get featured tutorials.
     */
    public function featured()
    {
        $tutorials = Tutorial::where('status', 'active')
            ->where('is_featured', 1)
            ->latest()
            ->get()
            ->map(function ($t) {
                return $this->formatTutorial($t);
            });

        return response()->json([
            'success'   => true,
            'count'     => $tutorials->count(),
            'tutorials' => $tutorials,
            'data'      => $tutorials,
        ]);
    }

    /**
     * Show single tutorial.
     */
    public function show($id)
    {
        $tutorial = Tutorial::find($id);

        if (!$tutorial) {
            return response()->json([
                'success' => false,
                'message' => 'Tutorial not found.'
            ], 404);
        }

        return response()->json([
            'success'  => true,
            'tutorial' => $this->formatTutorial($tutorial),
            'data'     => $this->formatTutorial($tutorial),
        ]);
    }

    /**
     * Store Tutorial (Admin).
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'video_url'   => 'nullable|string|max:255',
            'category'    => 'nullable|string|max:100',
            'is_featured' => 'nullable|boolean',
            'thumbnail'   => 'nullable|image|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $data = $request->only(['title', 'description', 'video_url', 'category']);
        $data['is_featured'] = $request->input('is_featured', 0);
        $data['status'] = 'active';

        if ($request->hasFile('thumbnail')) {
            $destDir = public_path('uploads/tutorials');
            if (!file_exists($destDir)) {
                mkdir($destDir, 0777, true);
            }
            $f = $request->file('thumbnail');
            $fn = time() . '_thumb_' . uniqid() . '.' . $f->getClientOriginalExtension();
            $f->move($destDir, $fn);
            $data['thumbnail'] = 'uploads/tutorials/' . $fn;
        }

        $tutorial = Tutorial::create($data);

        return response()->json([
            'success'  => true,
            'message'  => 'Tutorial created successfully.',
            'tutorial' => $this->formatTutorial($tutorial),
        ], 201);
    }

    /**
     * Update Tutorial (Admin).
     */
    public function update(Request $request, $id)
    {
        $tutorial = Tutorial::find($id);

        if (!$tutorial) {
            return response()->json([
                'success' => false,
                'message' => 'Tutorial not found.'
            ], 404);
        }

        $tutorial->update($request->only(['title', 'description', 'video_url', 'category', 'is_featured', 'status']));

        return response()->json([
            'success'  => true,
            'message'  => 'Tutorial updated successfully.',
            'tutorial' => $this->formatTutorial($tutorial),
        ]);
    }

    /**
     * Delete Tutorial (Admin).
     */
    public function destroy($id)
    {
        $tutorial = Tutorial::find($id);

        if (!$tutorial) {
            return response()->json([
                'success' => false,
                'message' => 'Tutorial not found.'
            ], 404);
        }

        $tutorial->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tutorial deleted successfully.'
        ]);
    }

    protected function formatTutorial($t)
    {
        $thumbUrl = null;
        if ($t->thumbnail) {
            $thumbUrl = str_starts_with($t->thumbnail, 'http') ? $t->thumbnail : asset($t->thumbnail);
        }

        return [
            'id'            => $t->id,
            'title'         => $t->title,
            'description'   => $t->description,
            'video_url'     => $t->video_url,
            'thumbnail'     => $t->thumbnail,
            'thumbnail_url' => $thumbUrl,
            'category'      => $t->category,
            'is_featured'   => (bool) $t->is_featured,
            'status'        => $t->status,
            'created_at'    => $t->created_at ? $t->created_at->toIso8601String() : null,
        ];
    }
}
