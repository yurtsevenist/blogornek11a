<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostImage;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BlogController extends Controller
{
    public function adminPosts()
    {
        return view('admin.posts.index', ['posts' => Post::with('categories')->latest()->paginate(15)]);
    }

    public function createPost()
    {
        return view('admin.posts.form', [
            'post' => new Post(),
            'uploadToken' => old('upload_token', (string) Str::uuid()),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function storePost(Request $request)
    {
        $data = $this->validatePost($request);
        $categoryIds = $this->resolveCategoryIds($data['category_ids']);
        unset($data['category_ids']);
        $uploadToken = $request->validate(['upload_token' => ['required', 'uuid']])['upload_token'];
        $request->validate(['cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120']]);
        $data['body'] = $this->sanitizeBody($data['body']);
        $data['body'] = $this->localizeRemoteImages($data['body'], $request->user()->id, $uploadToken);
        $data['cover_image'] = $request->file('cover_image')?->store('posts/covers', 'public');
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['user_id'] = $request->user()->id;
        $data['author_name'] = $data['author_name'] ?: $request->user()->name;
        $data['published_at'] = $data['is_published'] ? ($data['published_at'] ?? now()) : null;

        $post = Post::create($data);
        $post->categories()->sync($categoryIds);
        $this->syncPostImages($post, $request->user()->id, $uploadToken, $data['body']);
        $this->clearPublishedPostCache($post->id);

        return redirect()->route('admin.posts.index')->with('toast', 'Blog yazısı oluşturuldu.');
    }

    public function editPost(Post $post)
    {
        return view('admin.posts.form', [
            'post' => $post->load('categories'),
            'uploadToken' => old('upload_token', (string) Str::uuid()),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function updatePost(Request $request, Post $post)
    {
        $data = $this->validatePost($request);
        $categoryIds = $this->resolveCategoryIds($data['category_ids']);
        unset($data['category_ids']);
        $uploadToken = $request->validate(['upload_token' => ['required', 'uuid']])['upload_token'];
        $request->validate(['cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120']]);
        $data['body'] = $this->sanitizeBody($data['body']);
        $data['body'] = $this->localizeRemoteImages($data['body'], $request->user()->id, $uploadToken);
        if ($request->hasFile('cover_image')) {
            $newCover = $request->file('cover_image')->store('posts/covers', 'public');
            $this->deleteManagedCover($post->cover_image);
            $data['cover_image'] = $newCover;
        } else {
            unset($data['cover_image']);
        }
        $data['slug'] = $this->uniqueSlug($data['title'], $post->id);
        $data['author_name'] = $data['author_name'] ?: $request->user()->name;
        $data['published_at'] = $data['is_published'] ? ($data['published_at'] ?? $post->published_at ?? now()) : null;

        $post->update($data);
        $post->categories()->sync($categoryIds);
        $this->syncPostImages($post, $request->user()->id, $uploadToken, $data['body']);
        $this->clearPublishedPostCache($post->id);

        return redirect()->route('admin.posts.index')->with('toast', 'Blog yazısı güncellendi.');
    }

    public function destroyPost(Post $post)
    {
        $this->deleteManagedCover($post->cover_image);
        foreach ($post->images as $image) {
            Storage::disk('public')->delete($image->path);
        }
        $post->delete();
        $this->clearPublishedPostCache($post->id);

        return redirect()->route('admin.posts.index')->with('toast', 'Blog yazısı silindi.');
    }

    public function uploadPostImage(Request $request, string $token)
    {
        abort_unless(Str::isUuid($token), 404);

        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:10240'],
        ]);

        $postImage = $this->savePostImage($validated['image']->get(), $request->user()->id, $token);

        return response()->json([
            'id' => $postImage->id,
            'url' => Storage::disk('public')->url($postImage->path),
        ]);
    }

    public function importPostImage(Request $request, string $token)
    {
        abort_unless(Str::isUuid($token), 404);

        $validated = $request->validate([
            'urls' => ['required', 'array', 'min:1', 'max:40'],
            'urls.*' => ['required', 'url', 'max:2048'],
        ]);
        $images = [];

        foreach ($validated['urls'] as $index => $url) {
            try {
                $postImage = $this->downloadPostImage($url, $request->user()->id, $token);
                $images[$index] = [
                    'id' => $postImage->id,
                    'url' => Storage::disk('public')->url($postImage->path),
                ];
            } catch (\Throwable $exception) {
                $images[$index] = ['error' => 'Görsel içe aktarılamadı.'];
            }
        }

        return response()->json(['images' => $images]);
    }

    private function downloadPostImage(string $url, int $userId, string $token): PostImage
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower(rtrim($parts['host'] ?? '', '.'));
        abort_unless(in_array($scheme, ['http', 'https'], true) && $host !== '', 422, 'Görsel adresi geçersiz.');
        abort_if(isset($parts['user']) || isset($parts['pass']), 422, 'Görsel adresi geçersiz.');
        abort_if(isset($parts['port']) && $parts['port'] !== ($scheme === 'https' ? 443 : 80), 422, 'Görsel sunucusu portu geçersiz.');
        $this->assertPublicImageHost($host);

        $response = Http::timeout(15)
            ->withOptions(['allow_redirects' => false])
            ->get($url);

        abort_unless($response->successful(), 422, 'Görsel adresinden dosya alınamadı.');

        $contents = $response->body();
        abort_if(strlen($contents) > 10 * 1024 * 1024, 422, 'Görsel 10 MB sınırını aşıyor.');

        return $this->savePostImage($contents, $userId, $token);
    }

    private function assertPublicImageHost(string $host): void
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $addresses = [$host];
        } else {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
            $addresses = [];
            foreach ($records as $record) {
                if (isset($record['ip'])) $addresses[] = $record['ip'];
                if (isset($record['ipv6'])) $addresses[] = $record['ipv6'];
            }
        }

        abort_if(empty($addresses), 422, 'Görsel sunucusu çözümlenemedi.');
        foreach ($addresses as $address) {
            abort_unless(filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE), 422, 'Özel ağlardaki görsel adreslerine izin verilmiyor.');
        }
    }

    private function savePostImage(string $contents, int $userId, string $token): PostImage
    {
        abort_unless(function_exists('imagewebp'), 500, 'Sunucuda WebP dönüştürme desteği bulunamadı.');

        $image = @imagecreatefromstring($contents);
        if (! $image) {
            abort(422, 'Dosya geçerli bir görsel değil.');
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);
        ob_start();
        $converted = imagewebp($image, null, 85);
        $webpContents = ob_get_clean();
        imagedestroy($image);

        if (! $converted || ! $webpContents) {
            abort(422, 'Görsel WebP biçimine dönüştürülemedi.');
        }

        $path = sprintf('posts/content/%d/%s/%s.webp', $userId, $token, Str::uuid());
        Storage::disk('public')->put($path, $webpContents);

        return PostImage::create([
            'user_id' => $userId,
            'upload_token' => $token,
            'path' => $path,
        ]);
    }

    private function validatePost(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['required', 'string', 'distinct', 'max:260'],
            'author_name' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:5000'],
            'body' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:5000'],
            'read_time' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'is_published' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        $data['is_published'] = $request->boolean('is_published');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['category_ids'] = $data['category_ids'] ?? [];

        return $data;
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'yazi';
        $slug = $base;
        $suffix = 2;

        while (Post::where('slug', $slug)->when($ignoreId, function ($query) use ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        })->exists()) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }

    private function resolveCategoryIds(array $values): array
    {
        $normalized = [];

        foreach ($values as $value) {
            $value = (string) $value;
            if (Str::startsWith($value, 'new:')) {
                $name = trim(Str::after($value, 'new:'));
                if ($name === '' || mb_strlen($name) > 255) {
                    throw ValidationException::withMessages([
                        'category_ids' => 'Yeni kategori adı 1 ile 255 karakter arasında olmalıdır.',
                    ]);
                }
                $normalized[] = ['new' => $name];
                continue;
            }

            if (! ctype_digit($value) || ! Category::whereKey((int) $value)->exists()) {
                throw ValidationException::withMessages([
                    'category_ids' => 'Seçilen kategorilerden biri geçersiz.',
                ]);
            }
            $normalized[] = ['id' => (int) $value];
        }

        $categoryIds = [];
        foreach ($normalized as $category) {
            if (isset($category['id'])) {
                $categoryIds[] = $category['id'];
                continue;
            }

            $name = $category['new'];
            $slug = Str::slug($name) ?: 'kategori';
            $existing = Category::where('slug', $slug)->first();
            if (! $existing) {
                $baseSlug = $slug;
                $suffix = 2;
                while (Category::where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $suffix++;
                }
                $existing = Category::create(['name' => $name, 'slug' => $slug]);
            }
            $categoryIds[] = $existing->id;
        }

        return array_values(array_unique($categoryIds));
    }

    private function sanitizeBody(string $body): string
    {
        $body = preg_replace('~<(script|style)\\b[^>]*>.*?</\\1>~is', '', $body);
        $body = strip_tags($body, '<p><br><h1><h2><h3><h4><blockquote><ul><ol><li><strong><b><em><i><u><s><a><img><hr><div><span>');
        $body = preg_replace('/\\s+on[a-z]+\\s*=\\s*("[^"]*"|\'[^\']*\'|[^\\s>]+)/i', '', $body);
        $body = preg_replace("~(href|src)\\s*=\\s*([\"'])\\s*javascript:[^\"']*\\2~i", '$1="#"', $body);

        return $body;
    }

    private function localizeRemoteImages(string $body, int $userId, string $uploadToken): string
    {
        $previousErrorMode = libxml_use_internal_errors(true);
        $document = new \DOMDocument('1.0', 'UTF-8');
        $document->loadHTML('<?xml encoding="UTF-8"><div id="post-body-root">' . $body . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);

        $container = $document->getElementById('post-body-root') ?: $document->getElementsByTagName('div')->item(0);
        if (! $container) {
            return $body;
        }

        $images = [];
        foreach ($container->getElementsByTagName('img') as $image) {
            $images[] = $image;
        }

        foreach ($images as $image) {
            if ($image->hasAttribute('data-post-image-id')) {
                continue;
            }

            $source = $image->getAttribute('src');
            if (! preg_match('~^https?://~i', $source)) {
                continue;
            }

            try {
                $postImage = $this->downloadPostImage($source, $userId, $uploadToken);
            } catch (\Throwable $exception) {
                throw ValidationException::withMessages([
                    'body' => 'İçerikteki bir görsel içe aktarılamadı. Görseli kaldırıp yeniden ekleyin veya dosya olarak yükleyin.',
                ]);
            }
            $image->setAttribute('src', Storage::disk('public')->url($postImage->path));
            $image->setAttribute('data-post-image-id', (string) $postImage->id);
            $image->removeAttribute('srcset');
            $image->removeAttribute('sizes');
        }

        $localizedBody = '';
        foreach ($container->childNodes as $child) {
            $localizedBody .= $document->saveHTML($child);
        }

        return $localizedBody;
    }

    private function deleteManagedCover(?string $path): void
    {
        if ($path && Str::startsWith($path, 'posts/covers/')) {
            Storage::disk('public')->delete($path);
        }
    }

    private function syncPostImages(Post $post, int $userId, string $uploadToken, string $body): void
    {
        preg_match_all('/data-post-image-id="(\d+)"/', $body, $matches);
        $referencedIds = array_values(array_unique(array_map('intval', $matches[1] ?? [])));

        $existingImages = $post->images()->whereIn('id', $referencedIds)->get();
        $newImages = PostImage::query()
            ->whereNull('post_id')
            ->where('user_id', $userId)
            ->where('upload_token', $uploadToken)
            ->whereIn('id', $referencedIds)
            ->get();

        foreach ($newImages as $image) {
            $image->update(['post_id' => $post->id]);
        }

        $keptIds = $existingImages->pluck('id')->merge($newImages->pluck('id'))->all();
        $unusedImages = $post->images()->whereNotIn('id', $keptIds)->get();
        $unusedPendingImages = PostImage::query()
            ->whereNull('post_id')
            ->where('user_id', $userId)
            ->where('upload_token', $uploadToken)
            ->whereNotIn('id', $referencedIds)
            ->get();

        foreach ($unusedImages->merge($unusedPendingImages) as $image) {
            Storage::disk('public')->delete($image->path);
            $image->delete();
        }
    }

    public function index()
    {
        $posts = $this->cachedPublishedPosts(6);

        return view('pages.main', compact('posts'));
    }

    public function about()
    {
        return view('pages.about');
    }

    public function post()
    {
        $posts = $this->cachedPublishedPosts();

        return view('pages.post', compact('posts'));
    }

    public function postDetail($id)
    {
        $post = $this->cachedPublishedPost($id);

        return view('pages.post-detail', ['post' => $post]);
    }

    public function previewPost(Post $post)
    {
        return view('pages.post-detail', [
            'post' => $post,
            'isPreview' => true,
        ]);
    }

    public function contact()
    {
        return view('pages.contact');
    }

    private function cachedPublishedPosts(?int $limit = null)
    {
        $ids = Post::query()
            ->where('is_published', true)
            ->where(function ($query) {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->orderByDesc('published_at')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->pluck('id');

        return $ids->map(fn ($id) => $this->cachedPublishedPost($id))
            ->filter()
            ->values();
    }

    private function cachedPublishedPost(int $postId): Post
    {
        return Cache::rememberForever('blog:published-post:' . $postId, function () use ($postId) {
            return $this->publishedPostQuery()->findOrFail($postId);
        });
    }

    private function publishedPostQuery()
    {
        return Post::query()
            ->select([
                'id', 'user_id', 'title', 'slug', 'author_name', 'excerpt', 'body',
                'cover_image', 'meta_title', 'meta_description', 'read_time',
                'is_published', 'is_featured', 'published_at', 'created_at', 'updated_at',
            ])
            ->with('categories')
            ->where('is_published', true)
            ->where(function ($query) {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->orderByDesc('published_at');
    }

    private function clearPublishedPostCache(int $postId): void
    {
        Cache::forget('blog:published-post:' . $postId);
    }
}
