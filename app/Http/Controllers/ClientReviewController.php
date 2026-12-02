<?php

namespace App\Http\Controllers;

use App\Models\ClientReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ClientReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $reviews = ClientReview::paginate(config('app.pagination_per_page'));

        return view('client-reviews.index', compact('reviews'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('client-reviews.form');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'client_name' => 'required|string|max:255',
            'company_name' => 'required|string|max:255',
            'job_title' => 'required|string|max:255',
            'review' => 'required|string',
            'rating' => 'required|integer|min:1|max:5',
            'client_avatar' => 'nullable|string',
            'video_link' => 'nullable',
            'duration' => 'nullable|string|max:100',
        ]);

        $data = $request->except(['video_link', 'client_avatar']);

        // Handle avatar upload
        if ($request->client_avatar) {
            $image = $request->client_avatar;
            $image = str_replace('data:image/png;base64,', '', $image);
            $image = base64_decode($image);

            $fileName = 'client-reviews/avatars/'.uniqid().'.png';
            Storage::disk('public')->put($fileName, $image);

            $data['client_avatar'] = '/storage/'.$fileName;
        }

        // Handle video upload (both file and base64)
        if ($request->video_link) {
            // Check if it's base64 encoded
            if (strpos($request->video_link, 'data:video') === 0) {
                // Extract mime type and base64 data
                preg_match('/data:video\/([a-zA-Z0-9]+);base64,(.*)/', $request->video_link, $matches);
                $extension = $matches[1] ?? 'webm';
                $videoData = base64_decode($matches[2]);

                $fileName = 'client-reviews/videos/'.uniqid().'.'.$extension;
                Storage::disk('public')->put($fileName, $videoData);

                $data['video_link'] = '/storage/'.$fileName;
            }
        } elseif ($request->hasFile('video_link')) {
            $videoPath = $request->file('video_link')->store('client-reviews/videos', 'public');
            $data['video_link'] = '/storage/' . $videoPath;
        }

        ClientReview::create($data);

        if ($request->routeIs('review.store')) {
            return redirect()->route('review.thankyou')->with('success', 'Thank you for sharing your review!');
        }

        return redirect()->route('client-reviews.index')->with('success', 'Client review created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(ClientReview $clientReview)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ClientReview $clientReview)
    {
        return view('client-reviews.form', compact('clientReview'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ClientReview $clientReview)
    {
        $request->validate([
            'client_name' => 'required|string|max:255',
            'company_name' => 'required|string|max:255',
            'job_title' => 'required|string|max:255',
            'review' => 'required|string',
            'rating' => 'required|integer|min:1|max:5',
            'client_avatar' => 'nullable|string',
            'video_link' => 'nullable|file|mimes:mp4,mov,avi,wmv|max:51200', // 50MB max
            'duration' => 'nullable|string|max:100',
        ]);

        $data = $request->except(['video_link', 'client_avatar']);
        // Handle avatar upload
        if ($request->client_avatar) {
            // Delete old avatar if exists
            if ($clientReview->client_avatar) {
                $oldAvatarPath = str_replace('/storage/', '', $clientReview->client_avatar);
                if (Storage::disk('public')->exists($oldAvatarPath)) {
                    Storage::disk('public')->delete($oldAvatarPath);
                }
            }

            $image = $request->client_avatar;
            $image = str_replace('data:image/png;base64,', '', $image);
            $image = base64_decode($image);

            $fileName = 'client-reviews/avatars/'.uniqid().'.png';
            Storage::disk('public')->put($fileName, $image);

            $data['client_avatar'] = '/storage/'.$fileName;
        }
        // Handle video upload
        if ($request->hasFile('video_link')) {
            // Delete old video if exists
            if ($clientReview->video_link && Storage::disk('public')->exists($clientReview->video_link)) {
                Storage::disk('public')->delete($clientReview->video_link);
            }

            // Upload new video
            $videoPath = $request->file('video_link')->store('client-reviews/videos', 'public');
            $data['video_link'] = asset('storage/' . $videoPath);
        }

        $clientReview->update($data);

        if (!$request->has('public_review')) {
            return redirect()->route('client-reviews.index')->with('success', 'Client review updated successfully.');
        } else {
            return redirect()->route('review.thankyou')->with('success', 'Client review updated successfully.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ClientReview $clientReview)
    {
        // Delete video file if exists
        if ($clientReview->video_link && Storage::disk('public')->exists($clientReview->video_link)) {
            Storage::disk('public')->delete($clientReview->video_link);
        }

        $clientReview->delete();

        return redirect()->route('client-reviews.index')->with('success', 'Client review deleted successfully.');
    }
}
