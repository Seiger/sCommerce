<?php namespace Seiger\sCommerce\Services;

/**
 * Read named class/interface ancestry without including PHP or resolving attributes.
 *
 * Only namespace imports and declaration headers matter. Method bodies, strings,
 * attributes, traits and anonymous classes cannot supply executable discovery code.
 * Runtime Reflection remains authoritative after a candidate passes this prefilter.
 *
 * @since 1.5.0
 */
final class MethodDeclarationReader
{
    /**
     * Extract declarations, resolving ordinary, aliased and grouped class imports.
     *
     * Tokenization deliberately does not use TOKEN_PARSE: an unrelated file with a
     * syntax error must not break discovery. A relevant invalid file is rejected by
     * the existing catch around runtime autoload/Reflection.
     *
     * @param string $source PHP source read as data
     * @return array<string, array{name: string, parents: list<string>, class: bool}>
     * @since 1.5.0
     */
    public function read(string $source): array
    {
        $tokens = array_values(array_filter(token_get_all($source), static fn ($t) => !is_array($t)
            || !in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
        $namespace = ''; $imports = []; $depth = 0; $namespaceDepth = 0; $result = [];
        for ($i = 0, $count = count($tokens); $i < $count; $i++) {
            $token = $tokens[$i];
            if ($token === '{') { $depth++; continue; }
            if ($token === '}') { $depth--; continue; }
            if (!is_array($token)) { continue; }
            if (in_array($token[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true)) { $depth++; continue; }
            if ($token[0] === T_NAMESPACE) {
                $namespace = ''; $imports = [];
                while (++$i < $count && $tokens[$i] !== ';' && $tokens[$i] !== '{') {
                    $namespace .= is_array($tokens[$i]) ? $tokens[$i][1] : $tokens[$i];
                }
                if (($tokens[$i] ?? null) === '{') { $depth++; }
                $namespaceDepth = $depth;
                continue;
            }
            if ($token[0] === T_USE && $depth === $namespaceDepth && ($tokens[$i + 1] ?? null) !== '(') {
                $use = [];
                while (++$i < $count && $tokens[$i] !== ';') { $use[] = $tokens[$i]; }
                $imports = array_replace($imports, $this->imports($use));
                continue;
            }
            if (!in_array($token[0], [T_CLASS, T_INTERFACE, T_TRAIT], true)
                || !is_array($tokens[$i + 1] ?? null) || $tokens[$i + 1][0] !== T_STRING) { continue; }
            $name = ltrim($namespace . '\\' . $tokens[++$i][1], '\\');
            $parents = []; $parent = ''; $ancestry = false;
            while (++$i < $count && $tokens[$i] !== '{' && $tokens[$i] !== ';') {
                $part = $tokens[$i];
                if (is_array($part) && in_array($part[0], [T_EXTENDS, T_IMPLEMENTS], true)) {
                    if ($parent !== '') { $parents[] = $this->resolveName($parent, $namespace, $imports); $parent = ''; }
                    $ancestry = true;
                } elseif ($part === ',') {
                    if ($parent !== '') { $parents[] = $this->resolveName($parent, $namespace, $imports); $parent = ''; }
                } elseif ($ancestry) { $parent .= is_array($part) ? $part[1] : $part; }
            }
            if ($parent !== '') { $parents[] = $this->resolveName($parent, $namespace, $imports); }
            if ($token[0] !== T_TRAIT) {
                $parents = array_values(array_unique(array_merge($result[strtolower($name)]['parents'] ?? [], $parents)));
                $result[strtolower($name)] = ['name' => $name, 'parents' => $parents,
                    'class' => $token[0] === T_CLASS || ($result[strtolower($name)]['class'] ?? false)];
            }
            if (($tokens[$i] ?? null) === '{') { $i = $this->blockEnd($tokens, $i); }
        }
        return $result;
    }

    /**
     * Resolve one namespace use statement, including mixed grouped imports.
     * Function/constant imports are ignored because they do not name ancestors.
     * @param array<array|string> $tokens Significant tokens between use and semicolon
     * @return array<string, string> Lowercase alias to fully qualified class name
     * @since 1.5.0
     */
    private function imports(array $tokens): array
    {
        $prefix = ''; $entry = []; $result = [];
        $statementType = is_array($tokens[0] ?? null) ? $tokens[0][0] : null;
        if (in_array($statementType, [T_FUNCTION, T_CONST], true)) { return []; }
        foreach (array_merge($tokens, [',']) as $token) {
            if ($token === '{') {
                $prefix = implode('', array_map(static fn ($t) => is_array($t) ? $t[1] : $t, $entry));
                $entry = [];
            } elseif ($token === ',' || $token === '}') {
                $result = array_replace($result, $this->importEntry($prefix, $entry)); $entry = [];
            } else { $entry[] = $token; }
        }
        return $result;
    }

    /**
     * Convert a single import entry and its optional alias into class metadata.
     * @param string $prefix Group prefix, or empty for an ordinary import
     * @param array<array|string> $tokens One comma-delimited import entry
     * @return array<string, string> One alias mapping, or empty for non-class imports
     * @since 1.5.0
     */
    private function importEntry(string $prefix, array $tokens): array
    {
        $name = ''; $alias = ''; $as = false;
        foreach ($tokens as $token) {
            if (is_array($token) && in_array($token[0], [T_FUNCTION, T_CONST], true)) { return []; }
            if (is_array($token) && $token[0] === T_AS) { $as = true; continue; }
            $text = is_array($token) ? $token[1] : $token;
            if ($as) { $alias .= $text; } else { $name .= $text; }
        }
        if ($name === '') { return []; }
        $name = ltrim($prefix . $name, '\\');
        $parts = explode('\\', $name);
        return [strtolower($alias ?: end($parts)) => $name];
    }

    /**
     * Apply PHP namespace-relative and import-alias rules to one ancestry name.
     * @param string $name Name exactly as declared, without whitespace/comments
     * @param string $namespace Current declaration namespace
     * @param array<string, string> $imports Current class imports
     * @return string Fully qualified name without its leading separator
     * @since 1.5.0
     */
    private function resolveName(string $name, string $namespace, array $imports): string
    {
        if (str_starts_with($name, '\\')) { return substr($name, 1); }
        if (str_starts_with(strtolower($name), 'namespace\\')) { return ltrim($namespace . '\\' . substr($name, 10), '\\'); }
        $parts = explode('\\', $name); $alias = strtolower($parts[0]);
        if (isset($imports[$alias])) { array_shift($parts); return $imports[$alias] . ($parts ? '\\' . implode('\\', $parts) : ''); }
        return ltrim($namespace . '\\' . $name, '\\');
    }

    /**
     * Skip a declaration body, accounting for interpolated string braces.
     * @param array<array|string> $tokens Significant PHP tokens
     * @param int $start Opening class/interface/trait brace
     * @return int Matching closing brace, or the last token in malformed source
     * @since 1.5.0
     */
    private function blockEnd(array $tokens, int $start): int
    {
        $depth = 1;
        for ($i = $start + 1, $count = count($tokens); $i < $count; $i++) {
            $token = $tokens[$i];
            if ($token === '{' || (is_array($token) && in_array($token[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) { $depth++; }
            elseif ($token === '}' && --$depth === 0) { return $i; }
        }
        return max($start, count($tokens) - 1);
    }
}
