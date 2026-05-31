<?php

namespace App\Http\Middleware;

use Closure;
use DOMDocument;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AjaxFragmentResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->ajax() && $request->header('X-Requested-With') !== 'XMLHttpRequest') {
            return $response;
        }

        if (! $request->header('X-Ajax-Fragment')) {
            return $response;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');

        if (! str_contains($contentType, 'text/html')) {
            return $response;
        }

        $html = $response->getContent();

        if (! is_string($html) || $html === '') {
            return $response;
        }

        $scope = $request->header('X-Ajax-Scope', 'global');
        $fragment = $scope === 'project'
            ? $this->extractProjectFragment($html)
            : $this->extractById($html, 'ajax-page-content');

        if ($fragment !== null) {
            $response->setContent($fragment);
        }

        return $response;
    }

    private function extractById(string $html, string $id): ?string
    {
        $dom = $this->loadDom($html);
        if ($dom === null) {
            return null;
        }

        $node = $dom->getElementById($id);

        return $node ? $dom->saveHTML($node) : null;
    }

    private function extractProjectFragment(string $html): ?string
    {
        $header = $this->extractById($html, 'project-header');
        $page = $this->extractById($html, 'project-page');

        if ($header === null || $page === null) {
            return null;
        }

        return $header.$page;
    }

    private function loadDom(string $html): ?DOMDocument
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);

        $loaded = $dom->loadHTML(
            '<?xml encoding="UTF-8">'.$html,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $loaded ? $dom : null;
    }
}
