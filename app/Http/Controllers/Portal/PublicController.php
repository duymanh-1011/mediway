<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublicController extends Controller
{
    public function home() { return view('public.home', ['news' => config('portal.news')]); }
    public function about() { return view('public.about'); }
    public function careProcess() { return view('public.care-process'); }
    public function support() { return view('public.support'); }
    public function news(Request $request)
    {
        $allNews = collect(config('portal.news'));
        $categories = $allNews->pluck('category')->unique()->values();
        $category = $request->query('danh-muc');
        $category = is_string($category) && $categories->contains($category) ? $category : null;
        $query = $request->query('q', '');
        $query = is_string($query) ? mb_substr(trim($query), 0, 100) : '';
        $normalize = fn (string $text) => mb_strtolower(Str::ascii($text));
        $news = $allNews->when($category, fn ($items) => $items->where('category', $category))
            ->when($query !== '', fn ($items) => $items->filter(function ($article) use ($normalize, $query) {
                $text = implode(' ', [$article['title'], $article['excerpt'], $article['category'],
                    ...array_map(fn ($section) => $section['title'].' '.$section['text'], $article['body'])]);

                return str_contains($normalize($text), $normalize($query));
            }))->values();

        return view('public.news.index', compact('news', 'categories', 'category', 'query'));
    }
    public function article(string $slug)
    {
        $article = collect(config('portal.news'))->firstWhere('slug', $slug);
        abort_unless($article, 404);
        return view('public.news.show', compact('article'));
    }
}
