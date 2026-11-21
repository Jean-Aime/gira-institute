<?php

declare(strict_types=1);

namespace Gira\Services;

use RuntimeException;

/**
 * Minimal, read-only ZIP reader.
 *
 * Hosting environments for this platform do not guarantee the PHP zip
 * extension, while a DOCX file is simply a ZIP archive. This reader uses only
 * zlib (gzinflate) and the central directory, which keeps document import
 * dependency-free. It never writes and never extracts to disk.
 */
final class ZipReader
{
    private string $data;

    /** @var array<string,array{method:int,compressed:int,size:int,offset:int}> */
    private array $entries = [];

    private function __construct(string $data)
    {
        $this->data = $data;
        $this->index();
    }

    public static function open(string $path): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('The archive could not be read.');
        }
        $data = (string) file_get_contents($path);
        if (substr($data, 0, 2) !== 'PK') {
            throw new RuntimeException('The file is not a valid DOCX/ZIP archive.');
        }
        return new self($data);
    }

    public static function fromString(string $data): self
    {
        return new self($data);
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->entries);
    }

    public function has(string $name): bool
    {
        return isset($this->entries[$name]);
    }

    public function read(string $name): ?string
    {
        if (!isset($this->entries[$name])) {
            return null;
        }
        $entry = $this->entries[$name];
        $offset = $entry['offset'];
        if (substr($this->data, $offset, 4) !== "PK\x03\x04") {
            return null;
        }
        $lengths = unpack('vname/vextra', substr($this->data, $offset + 26, 4));
        if ($lengths === false) {
            return null;
        }
        $dataStart = $offset + 30 + (int) $lengths['name'] + (int) $lengths['extra'];
        $compressed = substr($this->data, $dataStart, $entry['compressed']);

        if ($entry['method'] === 0) {
            return $compressed;
        }
        if ($entry['method'] === 8) {
            $inflated = @gzinflate($compressed);
            if ($inflated === false) {
                throw new RuntimeException('A compressed document part could not be decompressed.');
            }
            return $inflated;
        }
        throw new RuntimeException('The document uses an unsupported compression method.');
    }

    private function index(): void
    {
        $eocd = strrpos($this->data, "PK\x05\x06");
        if ($eocd === false) {
            throw new RuntimeException('The archive index is missing; the file may be corrupted.');
        }
        $meta = unpack('vdisk/vcddisk/ventries/vtotal/Vsize/Voffset', substr($this->data, $eocd + 4, 16));
        if ($meta === false) {
            throw new RuntimeException('The archive index could not be read.');
        }
        $offset = (int) $meta['offset'];
        $total = (int) $meta['total'];

        for ($i = 0; $i < $total; $i++) {
            if (substr($this->data, $offset, 4) !== "PK\x01\x02") {
                break;
            }
            $header = unpack(
                'vversion/vneeded/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vsize/vname/vextra/vcomment/vdisk/vinternal/Vexternal/Vlocal',
                substr($this->data, $offset + 4, 42)
            );
            if ($header === false) {
                break;
            }
            $name = substr($this->data, $offset + 46, (int) $header['name']);
            $this->entries[$name] = [
                'method' => (int) $header['method'],
                'compressed' => (int) $header['compressed'],
                'size' => (int) $header['size'],
                'offset' => (int) $header['local'],
            ];
            $offset += 46 + (int) $header['name'] + (int) $header['extra'] + (int) $header['comment'];
        }

        if ($this->entries === []) {
            throw new RuntimeException('The archive contains no readable entries.');
        }
    }
}
