<?php namespace Seiger\sCommerce\Services;

/**
 * Prefilter Composer classes by declaration ancestry instead of executing vendor files.
 *
 * The optimized classmap remains the discovery source. Files are read/tokenized as
 * data; only classes related to the requested interface reach runtime Reflection.
 * Loaded classes and aliases are inspected without autoload. Dynamic declarations
 * with no statically resolvable ancestor are not guessed or executed.
 *
 * @since 1.5.0
 */
final class MethodDiscovery
{
    private array $map = [];
    private array $nodes = [];
    private array $files = [];
    private array $matches = [];
    private array $visiting = [];

    /**
     * Select relevant named classes while preserving classmap order and exclusions.
     * Interface aliases and indirect class/interface inheritance are resolved before
     * autoload. A fresh invocation reads fresh metadata and does not cache on disk.
     * @param array<string, string> $classMap Composer's existing generated classmap
     * @param string $interface Target payment or delivery interface
     * @param list<string> $excluded Existing excluded namespace prefixes
     * @return list<string> Candidates still requiring runtime interface/abstract checks
     * @since 1.5.0
     */
    public function candidates(array $classMap, string $interface, array $excluded = []): array
    {
        $this->map = $this->nodes = $this->files = $this->matches = $this->visiting = [];
        foreach ($classMap as $name => $file) {
            if (is_string($name) && is_string($file)) { $this->map[strtolower(ltrim($name, '\\'))] = [$name, $file]; }
        }
        $result = [];
        foreach ($this->map as $key => [$name]) {
            foreach ($excluded as $prefix) {
                if (is_string($prefix) && str_starts_with($name, $prefix)) { continue 2; }
            }
            $node = $this->node($name);
            if (($node['class'] ?? false) && $this->related($key, strtolower(ltrim($interface, '\\')))) { $result[] = $name; }
        }
        return $result;
    }

    /**
     * Follow ancestry without recursion cycles or unbounded malformed graphs.
     * @param string $name Ancestry identifier with its original spelling for PSR lookup
     * @param string $target Lowercase target interface
     * @return bool Whether a statically known ancestry path reaches the target
     * @since 1.5.0
     */
    private function related(string $name, string $target): bool
    {
        $key = strtolower(ltrim($name, '\\'));
        if ($key === $target) { return true; }
        if (isset($this->matches[$key])) { return $this->matches[$key]; }
        if (isset($this->visiting[$key]) || count($this->visiting) >= 128) { return false; }
        $this->visiting[$key] = true; $match = false;
        foreach ($this->node($name)['parents'] ?? [] as $parent) {
            if ($this->related($parent, $target)) { $match = true; break; }
        }
        unset($this->visiting[$key]);
        return $this->matches[$key] = $match;
    }

    /**
     * Read one declaration from loaded metadata or its Composer-resolved source file.
     * Parent lookup may inspect excluded namespaces, but never autoloads them.
     * @param string $name Class/interface or ancestor name
     * @return array{name: string, parents: list<string>, class: bool}|null
     * @since 1.5.0
     */
    private function node(string $name): ?array
    {
        $key = strtolower(ltrim($name, '\\'));
        if (array_key_exists($key, $this->nodes)) { return $this->nodes[$key]; }
        $actual = $this->map[$key][0] ?? $name;
        if (class_exists($actual, false) || interface_exists($actual, false)) {
            $reflection = new \ReflectionClass($actual);
            $parents = $reflection->getInterfaceNames();
            if (strtolower($reflection->getName()) !== $key) { $parents[] = $reflection->getName(); }
            if ($parent = $reflection->getParentClass()) { $parents[] = $parent->getName(); }
            return $this->nodes[$key] = ['name' => $actual, 'parents' => $parents, 'class' => !$reflection->isInterface() && !$reflection->isTrait()];
        }
        $file = $this->map[$key][1] ?? null;
        if ($file === null && class_exists(\Composer\Autoload\ClassLoader::class, false)) {
            foreach (\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $loader) {
                if ($file = $loader->findFile($actual)) { break; }
            }
        }
        if (is_string($file) && is_file($file) && is_readable($file) && !isset($this->files[$file])) {
            $this->files[$file] = true;
            try {
                $source = file_get_contents($file);
                if ($source !== false) { $this->nodes = array_replace($this->nodes, (new MethodDeclarationReader())->read($source)); }
            } catch (\Throwable) {
                // Unreadable or un-tokenizable optional metadata is not an autoload fallback.
            }
        }
        return $this->nodes[$key] ??= null;
    }
}
