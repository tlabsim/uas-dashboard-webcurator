<?php

namespace UasDashboard\WebCurator\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\DashboardSso;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;

class TranslationController extends Controller
{
    private function api(Request $request, int $id): PendingRequest
    {
        $token = DashboardSso::token($request);
        abort_unless($token, 401);
        abort_unless($request->attributes->get('current_role_scope'), 403);

        return \Illuminate\Support\Facades\Http::baseUrl(config('web-api.api_base_url')."/editor/posts/$id")
            ->withToken($token)->acceptJson()->withoutRedirecting()->timeout(15);
    }

    public function show(Request $request, int $id)
    {
        try {
            $response = $this->api($request, $id)->get('translations', ['page' => max(1, $request->integer('page', 1))]);
        } catch (ConnectionException) {
            $response = null;
        }
        if (!$response?->successful() || !$response->json('data.source.hash')) {
            return to_route('dashboard.web_curator.posts.index')->with('error', 'Could not load this translation.');
        }

        $data = $response->json('data');
        $language = $data['source']['language'] === 'bn' ? 'en' : 'bn';
        $edition = collect($data['translations'])->firstWhere('language', $language);
        $original = $data['original'];
        // Show the original as text, not executable editor markup.
        $original['body'] = html_entity_decode(strip_tags(preg_replace(
            '~<(?:br\b[^>]*|/(?:p|h[1-6]|li|div|tr))>~i', "\n", $original['post_content'] ?? ''
        )), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return view('web_curator::posts.translation', [
            'postId' => $id, 'language' => $language, 'edition' => $edition,
            'source' => $data['source'], 'original' => $original, 'suggestions' => $data['suggestions'],
        ]);
    }

    public function update(Request $request, int $id, string $language)
    {
        $fields = $request->validate([
            'source_hash' => 'required|string|size:64', 'revision' => 'required|integer|min:0',
            'title' => 'required|string|max:4000', 'excerpt' => 'present|nullable|string|max:12000',
            'content' => 'present|nullable|string|max:1000000',
        ]);
        try {
            $response = $this->api($request, $id)->put("translations/$language", $fields);
        } catch (ConnectionException) {
            return $this->failure(null);
        }
        if (!$response->successful() || !$response->json('data.revision')) {
            return $this->failure($response);
        }

        return response()->json(['revision' => $response->json('data.revision')]);
    }

    public function dismiss(Request $request, int $id, int $suggestion)
    {
        try {
            $response = $this->api($request, $id)->delete("translation-suggestions/$suggestion");
        } catch (ConnectionException) {
            return $this->failure(null);
        }

        return $response->successful() && $response->json('status') === 'success'
            ? response()->json(['dismissed' => true]) : $this->failure($response);
    }

    private function failure(?Response $response)
    {
        $status = $response?->status();
        $message = match ($status) {
            409 => 'The post or translation changed. Copy your edits, then reload to compare before saving.',
            422 => 'Check the translated title, body and excerpt. Include every section present in the original.',
            401, 403, 404 => 'Check your sign-in and selected Web Curator role.',
            default => 'Web API unavailable. Please try again.',
        };

        return response()->json(['message' => $message], $response?->clientError() ? $status : 503);
    }
}
