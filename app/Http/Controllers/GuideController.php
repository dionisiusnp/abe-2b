<?php

namespace App\Http\Controllers;

use App\Support\Guides;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panduan pengguna (Section 13.7).
 *
 * Semua endpoint ada di belakang auth + throttle. Topik yang tidak lolos
 * filter server dijawab 404 — bukan 403 — supaya keberadaan fitur lain
 * tidak bocor.
 */
class GuideController extends Controller
{
    /** Halaman panduan penuh (fallback tanpa JS dan tujuan item menu akun). */
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $topics = Guides::topics($user);

        if ($request->query('format') === 'json') {
            return response()->json($this->payload($topics));
        }

        $requested = (string) $request->query('key', '');
        $active = $requested !== '' ? Guides::find($requested, $user) : null;

        if ($requested !== '' && $active === null) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $active ??= $topics[0] ?? null;

        return view('guides.index', [
            'topics' => $topics,
            'groups' => Guides::groups($topics),
            'active' => $active,
            'content' => $active === null ? null : Guides::content($active['key']),
            'supportEmail' => config('legal.support_email'),
        ]);
    }

    /** Isi satu topik: partial HTML untuk modal, halaman penuh bila dibuka langsung. */
    public function show(Request $request, string $key): View|JsonResponse
    {
        $user = $request->user();
        $topic = Guides::find($key, $user);

        if ($topic === null) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $content = Guides::content($key);

        if ($request->expectsJson() || $request->query('format') === 'json') {
            return response()->json([
                'key' => $topic['key'],
                'title' => $topic['title'],
                'group' => $topic['group'],
                'fallback' => $topic['fallback'],
                'url' => route('guides.show', ['key' => $topic['key']]),
                'html' => $content,
            ]);
        }

        $topics = Guides::topics($user);

        return view('guides.index', [
            'topics' => $topics,
            'groups' => Guides::groups($topics),
            'active' => $topic,
            'content' => $content,
            'supportEmail' => config('legal.support_email'),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $topics
     * @return array<string, mixed>
     */
    private function payload(array $topics): array
    {
        return [
            'topics' => array_map(fn (array $topic): array => [
                'key' => $topic['key'],
                'title' => $topic['title'],
                'group' => $topic['group'],
                'group_key' => $topic['group_key'],
                'keywords' => $topic['keywords'],
                'fallback' => $topic['fallback'],
                'url' => route('guides.show', ['key' => $topic['key']]),
            ], $topics),
            'groups' => Guides::groups($topics),
        ];
    }
}
