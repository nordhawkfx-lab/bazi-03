<?php

declare(strict_types=1);

namespace App\Content;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

final class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'p', 'strong', 'b', 'em', 'i', 'u', 's', 'small',
        'ul', 'ol', 'li', 'blockquote', 'hr', 'br',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'details', 'summary',
        'a', 'img',
        'div', 'span', 'article', 'section',
        'code', 'pre'
    ];

    private const DANGEROUS_TAGS = [
        'script', 'style', 'svg', 'math', 'object', 'embed', 'applet',
        'link', 'meta', 'base', 'form', 'input', 'button', 'textarea', 'select'
    ];

    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading'],
        'table' => ['class'],
        'th' => ['scope', 'colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
        'details' => ['open'],
        'div' => ['class', 'id', 'data-video-src', 'data-title'],
        'span' => ['class'],
        'p' => ['class'],
        'h1' => ['id'],
        'h2' => ['id'],
        'h3' => ['id'],
        'h4' => ['id'],
    ];

    /**
     * Membersihkan HTML mentah sesuai whitelist ketat, menolak script/event/style berbahaya,
     * dan mengubah iframe YouTube/Vimeo menjadi komponen deferred "click-to-load".
     *
     * @param string $rawHtml HTML mentah dari file konten
     * @return string HTML bersih yang aman disajikan
     */
    public function sanitize(string $rawHtml): string
    {
        if (trim($rawHtml) === '') {
            return '';
        }

        $dom = new DOMDocument();
        $libxmlState = libxml_use_internal_errors(true);

        // Bungkus dengan UTF-8 meta dan container div agar parsing HTML fragment stabil
        $wrapped = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="sanitizer-root">' 
                 . $rawHtml 
                 . '</div></body></html>';

        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($libxmlState);

        $xpath = new DOMXPath($dom);

        // 1. Hapus tag berbahaya secara menyeluruh
        foreach (self::DANGEROUS_TAGS as $dangerousTag) {
            $nodes = $xpath->query("//{$dangerousTag}");
            if ($nodes) {
                foreach ($nodes as $node) {
                    $node->parentNode?->removeChild($node);
                }
            }
        }

        // 2. Transformasi iframe video menjadi komponen click-to-load
        $iframes = $xpath->query('//iframe');
        if ($iframes) {
            foreach ($iframes as $iframe) {
                if ($iframe instanceof DOMElement) {
                    $this->transformIframeToClickToLoad($dom, $iframe);
                }
            }
        }

        // 3. Rekursif sanitasi seluruh elemen yang tersisa
        $root = $dom->getElementById('sanitizer-root');
        if (!$root) {
            return '';
        }

        $this->sanitizeNode($dom, $root);

        // 4. Ekstrak isi inner HTML dari container root
        $cleanHtml = '';
        foreach ($root->childNodes as $child) {
            $cleanHtml .= $dom->saveHTML($child);
        }

        return trim($cleanHtml);
    }

    /**
     * Memeriksa apakah konten memiliki setidaknya satu heading (h1/h2/h3) sesuai CON-01.
     */
    public function hasHeading(string $html): bool
    {
        return preg_match('/<h[1-3][^>]*>.*?<\/h[1-3]>/is', $html) === 1;
    }

    private function sanitizeNode(DOMDocument $dom, DOMNode $node): void
    {
        // Iterasi salinan childNodes agar mutasi tidak merusak loop
        $children = iterator_to_array($node->childNodes);
        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tagName = strtolower($child->nodeName);

                if (!in_array($tagName, self::ALLOWED_TAGS, true)) {
                    // Tag tidak diizinkan: ganti dengan teksnya saja atau hapus
                    $textNode = $dom->createTextNode($child->textContent);
                    $node->replaceChild($textNode, $child);
                    continue;
                }

                // Bersihkan atribut
                $this->sanitizeAttributes($child);

                // Rekursif untuk anak-anaknya
                $this->sanitizeNode($dom, $child);
            }
        }
    }

    private function sanitizeAttributes(DOMElement $element): void
    {
        $tagName = strtolower($element->nodeName);
        $allowedAttrs = self::ALLOWED_ATTRS[$tagName] ?? ['class'];

        $attrsToRemove = [];
        foreach ($element->attributes as $attr) {
            $attrName = strtolower($attr->nodeName);

            // Larang semua event handler (onclick, onerror, onload, dll)
            if (str_starts_with($attrName, 'on')) {
                $attrsToRemove[] = $attr->nodeName;
                continue;
            }

            // Larang style inline untuk mencegah style injection / clickjacking
            if ($attrName === 'style') {
                $attrsToRemove[] = $attr->nodeName;
                continue;
            }

            // Cek apakah ada di allowlist atribut untuk tag ini
            if (!in_array($attrName, $allowedAttrs, true)) {
                $attrsToRemove[] = $attr->nodeName;
                continue;
            }

            // Validasi URL pada href dan src
            if ($attrName === 'href' || $attrName === 'src') {
                $val = trim($attr->nodeValue);
                if ($this->isDangerousUrl($val)) {
                    $attrsToRemove[] = $attr->nodeName;
                }
            }
        }

        foreach ($attrsToRemove as $attrName) {
            $element->removeAttribute($attrName);
        }

        // Khusus link: pastikan rel="noopener noreferrer"
        if ($tagName === 'a' && $element->hasAttribute('href')) {
            $element->setAttribute('rel', 'noopener noreferrer');
        }

        // Khusus img: default loading="lazy"
        if ($tagName === 'img' && $element->hasAttribute('src')) {
            $element->setAttribute('loading', 'lazy');
        }
    }

    private function isDangerousUrl(string $url): bool
    {
        $lower = strtolower($url);
        // Hapus whitespace & kontrol karakter sebelum mencocokkan scheme
        $stripped = preg_replace('/[\x00-\x20\s]+/', '', $lower) ?? $lower;

        if (str_starts_with($stripped, 'javascript:') ||
            str_starts_with($stripped, 'data:') ||
            str_starts_with($stripped, 'vbscript:') ||
            str_starts_with($stripped, 'file:')) {
            return true;
        }

        return false;
    }

    private function transformIframeToClickToLoad(DOMDocument $dom, DOMElement $iframe): void
    {
        $src = trim($iframe->getAttribute('src'));
        $title = trim($iframe->getAttribute('title')) ?: 'Video Panduan';

        // Validasi domain iframe (hanya YouTube & Vimeo HTTPS)
        $parsed = parse_url($src);
        $scheme = $parsed['scheme'] ?? '';
        $host = strtolower($parsed['host'] ?? '');

        $isYouTube = ($scheme === 'https' && in_array($host, ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'youtu.be'], true));
        $isVimeo = ($scheme === 'https' && in_array($host, ['player.vimeo.com', 'vimeo.com'], true));

        if (!$isYouTube && !$isVimeo) {
            // Tolak dan hapus iframe domain asing / tidak tepercaya
            $iframe->parentNode?->removeChild($iframe);
            return;
        }

        $provider = $isYouTube ? 'YouTube' : 'Vimeo';

        // Ganti iframe dengan wadah Click-to-Load
        $container = $dom->createElement('div');
        $container->setAttribute('class', 'click-to-load-video');
        $container->setAttribute('data-video-src', htmlspecialchars($src, ENT_QUOTES, 'UTF-8'));
        $container->setAttribute('data-provider', $provider);

        $box = $dom->createElement('div');
        $box->setAttribute('class', 'video-placeholder');

        $titleElem = $dom->createElement('p');
        $strongElem = $dom->createElement('strong');
        $strongElem->textContent = "Video Eksternal: {$title} ({$provider})";
        $titleElem->appendChild($strongElem);

        $descElem = $dom->createElement('p');
        $descElem->setAttribute('class', 'muted');
        $descElem->textContent = "Memutar video ini akan mengirim permintaan ke penyedia pihak ketiga ({$provider}). Video tidak akan dimuat sebelum Anda menekan tombol di bawah.";

        $btn = $dom->createElement('button');
        $btn->setAttribute('type', 'button');
        $btn->setAttribute('class', 'btn primary btn-load-video');
        $btn->textContent = "Muat & Putar Video";

        $box->appendChild($titleElem);
        $box->appendChild($descElem);
        $box->appendChild($btn);
        $container->appendChild($box);

        $iframe->parentNode?->replaceChild($container, $iframe);
    }
}
