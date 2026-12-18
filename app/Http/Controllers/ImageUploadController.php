<?php

namespace App\Http\Controllers;

use App\Http\Requests\{AlbumImageUploadRequest, AvatarImageRequest, BodyImageUpload, PostImageUpload};
use App\Image;
use App\Services\AvatarUploadService;
use App\Services\ImageService;
use App\Services\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ImageUploadController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService,
        private readonly AvatarUploadService $avatarUploads,
        private readonly ImageService $imageService
    ) {}

    public function uploadPostImage(PostImageUpload $request): JsonResponse
    {
        $result = $this->imageUploadService->uploadCover($request->file('post_upload'));

        return response()->json($result);
    }

    public function uploadBodyImage(BodyImageUpload $request): JsonResponse
    {
        $url = $this->imageUploadService->uploadEditorAttachment(
            $request->user()->id,
            $request->attachmentType(),
            $request->file('upload_image_form_input')
        );

        return response()->json(['url' => $url]);
    }

    public function uploadAvatar(AvatarImageRequest $request): JsonResponse|RedirectResponse
    {
        $avatarUrl = $this->avatarUploads->upload(
            $request->user()->id,
            $request->file('avatar_upload'),
            $request->crop(),
        );

        if ($request->boolean('profile_form')) {
            return redirect()->route('user.profile', ['username' => $request->user()->username]);
        }

        return response()->json(['url' => $avatarUrl]);
    }

    public function uploadToAlbum(AlbumImageUploadRequest $request): JsonResponse
    {
        $data = $request->validated();
        $images = $this->imageUploadService->uploadAlbumPhotos(
            $request->user()->id,
            $data['album_name'],
            $data['images_upload']
        );

        return response()->json([
            'status' => 'success',
            'images' => array_map(fn (Image $image) => [
                'id' => $image->id,
                'name' => $image->name,
                'url' => $image->url,
                'url_thumbnail' => $image->url_thumbnail,
                'favorites_count' => 0,
                'is_favorited' => false,
            ], $images),
        ], 201);
    }

    public function deleteImage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'album' => 'required|integer',
            'id' => 'required|integer',
        ]);
        $this->imageService->deleteImage($request->user()->id, $data['album'], $data['id']);

        return response()->json(['status' => 'success']);
    }
}
