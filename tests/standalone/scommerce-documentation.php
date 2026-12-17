<?php

// php tests/standalone/scommerce-documentation.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

function documentationPages(string $directory): array
{
    $pages = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
    foreach ($files as $file) {
        if ($file->isFile() && $file->getExtension() === 'md') {
            $path = substr($file->getPathname(), strlen($directory) + 1);
            $pages[str_replace('\\', '/', $path)] = str_replace("\r\n", "\n", file_get_contents($file));
        }
    }
    ksort($pages);
    return $pages;
}

// Compare the Markdown conventions used by the guides. Prose and localized
// heading anchors can change. The site build resolves the actual anchors.
function documentationStructure(string $markdown): array
{
    $blocks = [];
    $text = preg_replace_callback('~```([^\n]*)\n(.*?)```~s', static function ($match) use (&$blocks) {
        preg_match_all('~\$\w+|(?:->|::)\w+~', $match[2], $identifiers);
        sort($identifiers[0]);
        $blocks[] = [trim($match[1]), $identifiers[0]];
        return '';
    }, $markdown);

    preg_match_all('~^(?:id|slug|sidebar_position): .*~m', $text, $metadata);
    preg_match_all('~^#+ ~m', $text, $headings);
    preg_match_all('~\]\(([^#)\n]*)[^)\n]*\)~', $text, $links);
    $structure = [
        'page metadata' => $metadata[0],
        'heading levels' => $headings[0],
        'link targets' => $links[1],
        'code examples' => $blocks,
    ];
    foreach (preg_split('~^#+ ~m', $text) as $index => $section) {
        preg_match_all('~`([^`\n]+)`~', $section, $inline);
        sort($inline[1]);
        $structure["section $index inline code"] = $inline[1];
        $structure["section $index table rows"] = preg_match_all('~^\|~m', $section);
    }
    return $structure;
}

$docs = dirname(__DIR__, 2) . '/docs';
$manifest = json_decode(file_get_contents("$docs/docs.json"), true, flags: JSON_THROW_ON_ERROR);
$source = $manifest['canonicalLocale'];
$pages = documentationPages("$docs/$source");
if (!$pages) {
    throw new RuntimeException("Missing source pages in docs/$source");
}
$expected = array_map('documentationStructure', $pages);
foreach (array_keys($manifest['locales']) as $locale) {
    if ($locale === $source) {
        continue;
    }
    $translations = documentationPages("$docs/$locale");
    foreach (array_diff_key($translations, $pages) as $path => $_) {
        throw new RuntimeException("docs/$locale/$path has no source in docs/$source");
    }
    foreach ($pages as $path => $original) {
        $file = "docs/$locale/$path";
        $translation = $translations[$path] ?? throw new RuntimeException("Missing $file");
        if ($locale === 'ru' && $translation !== $original) {
            throw new RuntimeException("$file must mirror docs/$source/$path");
        }
        $actual = documentationStructure($translation);
        foreach ($expected[$path] as $part => $value) {
            if ($actual[$part] !== $value) {
                throw new RuntimeException("$file differs from docs/$source/$path in $part");
            }
        }
    }
}
printf("Documentation OK (%d pages per locale, %d locales)\n", count($pages), count($manifest['locales']));
