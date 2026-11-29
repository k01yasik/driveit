<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $post = $this->resource;

        return [
            'id' => $post['id'],
            'slug' => $post['slug'],
            'title' => $post['title'],
            'name' => $post['name'],
            'description' => $post['description'],
            'caption' => $post['caption'],
            'image_path' => $post['image_path'],
            'date_published' => $post['date_published'],
            'views' => $post['views'],
            'rating_count' => $post['rating_count'],
            'comments_count' => $post['comments_count'],
            'viewer_voted' => $post['viewer_voted'],
            'user' => $post['user'] === null ? null : [
                'username' => $post['user']['username'],
                'profile' => ['avatar' => $post['user']['profile']['avatar'] ?? null],
            ],
            'categories' => array_map(fn (array $category): array => [
                'id' => $category['id'],
                'name' => $category['name'],
                'displayname' => $category['displayname'],
            ], $post['categories']),
            'pivot' => [
                'category_id' => $post['pivot']['category_id'],
                'post_id' => $post['pivot']['post_id'],
            ],
        ];
    }
}
