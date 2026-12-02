<?php

namespace App\Http\Controllers;

use App\Models\LegalDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LegalDocumentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            LegalDocument::query()
                ->orderBy('title')
                ->get(['slug', 'title', 'updated_at'])
        );
    }

    public function show(string $slug): JsonResponse
    {
        return response()->json($this->findDocument($slug));
    }

    public function download(string $slug): Response
    {
        $document = $this->findDocument($slug);

        return response($document->content)
            ->header('Content-Type', 'text/markdown; charset=UTF-8')
            ->header('Content-Disposition', "attachment; filename={$document->slug}.md");
    }

    public function update(Request $request, string $slug): JsonResponse
    {
        $document = $this->findDocument($slug);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:100000'],
        ]);

        $document->update($validated);

        return response()->json($document->refresh());
    }

    private function findDocument(string $slug): LegalDocument
    {
        return LegalDocument::query()->where('slug', $slug)->firstOrFail();
    }
}
