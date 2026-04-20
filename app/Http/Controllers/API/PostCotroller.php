<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Http\Controllers\API\BaseController;

class PostCotroller extends BaseController
{
    public function index()
    {
        $posts = Post::all();
        return $this->sendResponce($posts, 'All posts fetched');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'       => 'required',
            'description' => 'required',
            'image'       => 'required|mimes:png,jpg,jpeg,gif',
        ]);

        if ($validator->fails()) {
            // return response()->json([
            //     'status'  => false,
            //     'message' => 'Validation error',
            //     'errors'  => $validator->errors()->all(),
            // ], 401);
            return $this->sendError('Validation error',$validator->errors()->all());
        }

        $img       = $request->file('image');
        $ext       = $img->getClientOriginalExtension();
        $imageName = time() . '.' . $ext;
        $img->move(public_path('uploads'), $imageName); // ✅ correct way

        $post = Post::create([
            'title'       => $request->title,
            'description' => $request->description,
            'image'       => $imageName,
        ]);

        // return response()->json([
        //     'status'  => true,
        //     'message' => 'Post created successfully',
        //     'data'    => $post,
        // ], 200);
        return $this->sendResponce($post, 'Post created successfully');
    }

    public function show(string $id)
    {
        $post = Post::find($id);

        if (!$post) {
            // return response()->json([
            //     'status'  => false,
            //     'message' => 'Post not found',
            // ], 404);
            return $this->sendError('Post not found');

        }

        // return response()->json([
        //     'status'  => true,
        //     'message' => 'Post fetched',
        //     'data'    => $post,
        // ], 200);
        return $this->sendResponce($post, 'Post fetched');
    }

    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), [
            'title'       => 'required',
            'description' => 'required',
            'image'       => 'nullable|mimes:png,jpg,jpeg,gif', // nullable for update
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()->all(),
            ], 401);
        }

        $post = Post::where('id', $id)->first(); // ✅ get specific post

        if ($request->hasFile('image')) {
            // Delete old image
            $oldFile = public_path('uploads/' . $post->image);
            if (file_exists($oldFile)) { // ✅ PHP native file_exists
                unlink($oldFile);
            }
            $img       = $request->file('image');
            $ext       = $img->getClientOriginalExtension();
            $imageName = time() . '.' . $ext;
            $img->move(public_path('uploads'), $imageName);
        } else {
            $imageName = $post->image;
        }

        $post->update([
            'title'       => $request->title,
            'description' => $request->description,
            'image'       => $imageName,
        ]);

        // return response()->json([
        //     'status'  => true,
        //     'message' => 'Post updated successfully',
        //     'data'    => $post,
        // ], 200);
        return $this->sendResponce($post, 'Post updated successfully');

    }

    public function destroy(string $id)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json([
                'status'  => false,
                'message' => 'Post not found',
            ], 404);
        }

        $filePath = public_path('uploads/' . $post->image); // ✅ clean path
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $post->delete();

        // return response()->json([
        //     'status'  => true,
        //     'message' => 'Post deleted successfully',
        // ], 200);
        return $this->sendResponce($post, 'Post deleted successfully');

    }
}
