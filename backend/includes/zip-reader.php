<?php
/**
 * Read a Word .docx without ext-zip.
 *
 * A .docx is a ZIP archive; XAMPP's PHP on this machine has zlib but no zip
 * extension, and shared hosts are just as inconsistent. The reader below walks
 * the ZIP central directory and inflates one named entry with zlib, which is
 * enough for the single file the importer needs (`word/document.xml`).
 *
 * It intentionally refuses ZIP64 and encrypted entries: course documents are
 * ordinary archives, and a clear error is better than a half-read file.
 */

if (!function_exists('gira_zip_read_entry')) {
    /**
     * @return string|null Entry contents, or null when the entry is absent.
     * @throws RuntimeException on an archive that cannot be read safely.
     */
    function gira_zip_read_entry(string $path, string $wanted, int $maxBytes = 30 * 1024 * 1024): ?string
    {
        $handle = @fopen($path, 'rb');
        if (!$handle) {
            throw new RuntimeException('The Word file could not be opened.');
        }

        try {
            $size = filesize($path);
            if ($size === false || $size < 22) {
                throw new RuntimeException('This file is not a Word document.');
            }

            // End of central directory record: scan the last 64 KiB, which is
            // where it must live (the comment is limited to 65 535 bytes).
            $tailLength = min($size, 66560);
            fseek($handle, $size - $tailLength);
            $tail = fread($handle, $tailLength);
            $eocdPos = strrpos($tail, "PK\x05\x06");
            if ($eocdPos === false || strlen($tail) < $eocdPos + 22) {
                throw new RuntimeException('This file is not a valid Word document.');
            }

            $eocd = unpack(
                'vdisk/vcdDisk/ventriesDisk/ventries/VcdSize/VcdOffset/vcommentLength',
                substr($tail, $eocdPos + 4, 18)
            );
            if (($eocd['entries'] ?? 0) === 0xFFFF || ($eocd['cdOffset'] ?? 0) === 0xFFFFFFFF) {
                throw new RuntimeException('This Word document uses ZIP64, which is not supported. Re-save it as a regular .docx.');
            }

            $entryCount = (int)$eocd['entries'];
            $cdOffset   = (int)$eocd['cdOffset'];

            fseek($handle, $cdOffset);
            for ($index = 0; $index < $entryCount; $index++) {
                $header = fread($handle, 46);
                if (!is_string($header) || strlen($header) < 46 || substr($header, 0, 4) !== "PK\x01\x02") {
                    break;
                }

                $cd = unpack(
                    'vversionMade/vversionNeed/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/'
                    . 'vnameLength/vextraLength/vcommentLength/vdiskStart/vinternal/Vexternal/VlocalOffset',
                    substr($header, 4, 42)
                );

                $name = fread($handle, $cd['nameLength']);
                if ($cd['extraLength'] + $cd['commentLength'] > 0) {
                    fseek($handle, $cd['extraLength'] + $cd['commentLength'], SEEK_CUR);
                }
                if (!is_string($name) || strcasecmp(str_replace('\\', '/', $name), $wanted) !== 0) {
                    continue;
                }

                if (($cd['flags'] ?? 0) & 0x1) {
                    throw new RuntimeException('This Word document is encrypted. Remove the password and try again.');
                }
                if ((int)$cd['uncompressed'] > $maxBytes) {
                    throw new RuntimeException('This Word document is too large to import.');
                }

                fseek($handle, (int)$cd['localOffset']);
                $local = fread($handle, 30);
                if (!is_string($local) || strlen($local) < 30 || substr($local, 0, 4) !== "PK\x03\x04") {
                    throw new RuntimeException('This Word document is damaged.');
                }
                $lh = unpack(
                    'vversion/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/vnameLength/vextraLength',
                    substr($local, 4, 26)
                );
                fseek($handle, $lh['nameLength'] + $lh['extraLength'], SEEK_CUR);

                $compressed = (int)$cd['compressed'];
                $data = $compressed > 0 ? fread($handle, $compressed) : '';
                if (!is_string($data) || strlen($data) !== $compressed) {
                    throw new RuntimeException('This Word document is damaged.');
                }

                $method = (int)$cd['method'];
                if ($method === 0) {
                    $content = $data;
                } elseif ($method === 8) {
                    $content = @gzinflate($data);
                    if ($content === false) {
                        $content = @gzuncompress($data);
                    }
                    if ($content === false) {
                        throw new RuntimeException('This Word document could not be decompressed.');
                    }
                } else {
                    throw new RuntimeException('This Word document uses an unsupported compression method.');
                }

                if (strlen($content) > $maxBytes) {
                    throw new RuntimeException('This Word document is too large to import.');
                }

                return $content;
            }

            return null;
        } finally {
            fclose($handle);
        }
    }
}
