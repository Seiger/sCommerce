<?php namespace Seiger\sCommerce\Tests\Fixtures;

/** In-memory test storage implementing the session ID contract on PHP 8.4–8.6. @since 1.5.0 */
final class MemorySessionHandler implements \SessionHandlerInterface, \SessionIdInterface, \SessionUpdateTimestampHandlerInterface
{
    private array $values = [];

    /** Keep test sessions isolated from any filesystem/session service. @since 1.5.0 */
    public function open(string $path, string $name): bool { return true; }

    /** Finish an in-memory test session without external IO. @since 1.5.0 */
    public function close(): bool { return true; }

    /** Read only values written by this fixture instance. @since 1.5.0 */
    public function read(string $id): string|false { return $this->values[$id] ?? ''; }

    /** Store serialized session data in this fixture instance. @since 1.5.0 */
    public function write(string $id, string $data): bool { $this->values[$id] = $data; return true; }

    /** Remove only the requested synthetic session. @since 1.5.0 */
    public function destroy(string $id): bool { unset($this->values[$id]); return true; }

    /** Test session lifetime ends with the process; no external cleanup is needed. @since 1.5.0 */
    public function gc(int $max_lifetime): int|false { return 0; }

    /** Supply the explicit session ID method required by newer PHP interfaces. @since 1.5.0 */
    public function create_sid(): string { return bin2hex(random_bytes(20)); }

    /** Accept only IDs already stored by this synthetic handler. @since 1.5.0 */
    public function validateId(string $id): bool { return array_key_exists($id, $this->values); }

    /** Refresh serialized data without touching external timestamps. @since 1.5.0 */
    public function updateTimestamp(string $id, string $data): bool { return $this->write($id, $data); }
}
