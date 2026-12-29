<?php

namespace App\Support;

/** Checks the JSON produced by the editor. Only the nodes and marks our editor can make are accepted. */
class EditorContent
{
    public const EMPTY = '{"type":"doc","content":[{"type":"paragraph"}]}';

    private const NODES = [
        'paragraph', 'text', 'heading', 'bulletList', 'orderedList', 'listItem',
        'blockquote', 'codeBlock', 'hardBreak', 'horizontalRule',
    ];

    private const MARKS = ['bold', 'italic', 'underline', 'strike', 'code'];

    private const MAX_DEPTH = 100;

    public static function isValid(string $json): bool
    {
        $doc = json_decode($json, true, self::MAX_DEPTH);

        return is_array($doc)
            && ($doc['type'] ?? null) === 'doc'
            && self::validChildren($doc['content'] ?? null);
    }

    /** Plain text for the document list. */
    public static function excerpt(string $json, int $length = 160): string
    {
        $parts = [];
        $doc = json_decode($json, true, self::MAX_DEPTH) ?? [];
        array_walk_recursive($doc, function ($value, $key) use (&$parts) {
            if ($key === 'text') {
                $parts[] = $value;
            }
        });

        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', implode(' ', $parts))), 0, $length);
    }

    private static function validChildren(mixed $nodes): bool
    {
        if (! is_array($nodes) || ! array_is_list($nodes)) {
            return false;
        }

        foreach ($nodes as $node) {
            if (! self::validNode($node)) {
                return false;
            }
        }

        return true;
    }

    private static function validNode(mixed $node): bool
    {
        if (! is_array($node) || ! in_array($node['type'] ?? null, self::NODES, true)) {
            return false;
        }

        if ($node['type'] === 'text' && (! is_string($node['text'] ?? null) || $node['text'] === '')) {
            return false;
        }

        if ($node['type'] === 'heading' && ! in_array($node['attrs']['level'] ?? null, [1, 2, 3], true)) {
            return false;
        }

        foreach ($node['marks'] ?? [] as $mark) {
            if (! in_array($mark['type'] ?? null, self::MARKS, true)) {
                return false;
            }
        }

        return ! array_key_exists('content', $node) || self::validChildren($node['content']);
    }
}
