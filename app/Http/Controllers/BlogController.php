<?php

namespace App\Http\Controllers;

use App\Http\Resources\BlogResource;
use App\Http\Resources\BlogCollection;
use App\Models\Blog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

class BlogController extends Controller
{
    public function create(Request $request)
    {
        try {
            $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'required|string',
                'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            $path = $request->file('image')->store('images', 'public');

            $blog = Blog::create([
                'title' => $request->title,
                'description' => $request->description,
                'image' => $path,
                'user_id' => Auth::id(),
            ]);


            return response()->json([
                'success' => true,
                'message' => 'Blog created successfully.',
                'data' => new BlogResource($blog)
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create blog.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function index(Request $request)
    {
        try {
            $userId = Auth::id(); // logged-in user

            $query = Blog::query();

            // Sorting
            if ($request->has('sort')) {
                if ($request->sort === 'most_liked') {
                    $query->withCount('likes')->orderBy('likes_count', 'desc');
                } elseif ($request->sort === 'latest') {
                    $query->orderBy('created_at', 'desc');
                }
            }

            // Search
            if ($request->has('search')) {
                $query->where(function ($q) use ($request) {
                    $q->where('title', 'like', '%' . $request->search . '%')
                    ->orWhere('description', 'like', '%' . $request->search . '%');
                });
            }

            // Eager load user + only likes of current user (1 query)
            $blogs = $query->with([
                'user',
                'likes' => function ($q) use ($userId) {
                    $q->where('user_id', $userId);
                }
            ])->paginate(10);

            return response()->json([
                'success' => true,
                'message' => 'Blog list fetched successfully.',
                'data' => new BlogCollection($blogs)
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch blogs.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function edit(Request $request, $id)
    {
        try {
            $blog = Blog::findOrFail($id);

            $request->validate([
                'title' => 'sometimes|required|string|max:255',
                'description' => 'sometimes|required|string',
                'image' => 'sometimes|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('images', 'public');
                $blog->image = $path;
            }

            $blog->title = $request->input('title', $blog->title);
            $blog->description = $request->input('description', $blog->description);
            $blog->save();

            return response()->json([
                'success' => true,
                'message' => 'Blog updated successfully.',
                'data' => new BlogResource($blog)
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update blog.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $blog = Blog::findOrFail($id);
            $blog->delete();

            return response()->json([
                'success' => true,
                'message' => 'Blog deleted successfully.'
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete blog.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

     public function toggleLike($id)
    {
        try {
            $userId = Auth::id();
            $blog = Blog::findOrFail($id);
            $like = $blog->likes()->where('user_id', $userId)->first();

            if ($like) {
                // Unlike
                $like->delete();
                $isLiked = false;
                $message = 'Blog unliked successfully.';
            } else {
                // Like
                $blog->likes()->create([
                    'user_id' => $userId
                ]);
                $isLiked = true;
                $message = 'Blog liked successfully.';
            }

            $blog->load(['user', 'likes' => function($q) use ($userId) {
                $q->where('user_id', $userId);
            }]);

            // Append dynamic `is_liked` attribute
            $blogResource = new BlogResource($blog);
            $blogResource->additional(['is_liked' => $isLiked]);

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $blogResource,
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle like.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

}
