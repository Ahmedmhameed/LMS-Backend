<?php

namespace App\Services\Content;

use DOMDocument;
use DOMElement;

class HtmlSanitizerService
{
    /**
     * Allowed iframe hostnames for educational video/audio/slide embeds.
     */
    protected const ALLOWED_IFRAME_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'youtube-nocookie.com',
        'www.youtube-nocookie.com',
        'player.vimeo.com',
        'drive.google.com',
        'docs.google.com',
        'w.soundcloud.com',
        'slideshare.net',
        'www.slideshare.net',
    ];

    /**
     * Disallowed HTML tags stripped out during sanitization.
     */
    protected const DISALLOWED_TAGS = [
        'script',
        'style',
        'object',
        'embed',
        'applet',
        'form',
        'input',
        'button',
        'select',
        'textarea',
        'link',
        'meta',
        'base',
        'frame',
        'frameset',
    ];

    public function sanitize(?string $html): string
    {
        if (! $html || trim($html) === '') {
            return '';
        }

        $libxmlState = libxml_use_internal_errors(true);

        $dom = new DOMDocument();
        // Load with UTF-8 encoding wrapper
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $container = $dom->getElementsByTagName('div')->item(0);
        if (! $container) {
            libxml_use_internal_errors($libxmlState);

            return '';
        }

        $this->cleanNode($dom, $container);

        $sanitizedHtml = '';
        foreach ($container->childNodes as $child) {
            $sanitizedHtml .= $dom->saveHTML($child);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($libxmlState);

        return trim($sanitizedHtml);
    }

    protected function cleanNode(DOMDocument $dom, DOMElement $element): void
    {
        $nodesToRemove = [];

        foreach ($element->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE && $child instanceof DOMElement) {
                $tagName = strtolower($child->tagName);

                if (in_array($tagName, self::DISALLOWED_TAGS, true)) {
                    $nodesToRemove[] = $child;

                    continue;
                }

                if ($tagName === 'iframe') {
                    $src = $child->getAttribute('src');
                    if (! $this->isAllowedIframeSrc($src)) {
                        $nodesToRemove[] = $child;

                        continue;
                    }
                }

                $this->cleanAttributes($child);
                $this->cleanNode($dom, $child);
            }
        }

        foreach ($nodesToRemove as $node) {
            $element->removeChild($node);
        }
    }

    protected function cleanAttributes(DOMElement $element): void
    {
        $attributesToRemove = [];

        foreach ($element->attributes as $attr) {
            $attrName = strtolower($attr->name);
            $attrValue = strtolower(trim($attr->value));

            // Remove all event handlers (onload, onclick, onerror, etc.)
            if (str_starts_with($attrName, 'on')) {
                $attributesToRemove[] = $attr->name;

                continue;
            }

            // Remove dangerous URI schemes
            if (in_array($attrName, ['href', 'src', 'action', 'data'], true)) {
                if (str_starts_with($attrValue, 'javascript:') || str_starts_with($attrValue, 'vbscript:') || str_starts_with($attrValue, 'data:text/html')) {
                    $attributesToRemove[] = $attr->name;
                }
            }
        }

        foreach ($attributesToRemove as $attrName) {
            $element->removeAttribute($attrName);
        }
    }

    public function isAllowedIframeSrc(?string $url): bool
    {
        if (! $url || trim($url) === '') {
            return false;
        }

        $parsed = parse_url($url);
        if (! isset($parsed['host'])) {
            return false;
        }

        $host = strtolower($parsed['host']);
        $scheme = strtolower($parsed['scheme'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        foreach (self::ALLOWED_IFRAME_HOSTS as $allowedHost) {
            if ($host === $allowedHost || str_ends_with($host, '.'.$allowedHost)) {
                return true;
            }
        }

        return false;
    }
}
