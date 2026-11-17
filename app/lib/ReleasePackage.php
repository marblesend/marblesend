<?php

declare(strict_types=1);

namespace App\Lib;

use ZipArchive;

/**
 * Opens a downloaded release zip, proves it is the one the vendor signed, and unpacks the update files into a staging
 * folder. Nothing outside that staging folder is ever written.
 *
 * Trust comes from one place: the signature over manifest.json (see ReleaseSignature). Everything else here only has
 * to make sure the zip says exactly what the manifest says. The sizes in the manifest are signed; the sizes in the zip's
 * own directory are not, so they are compared with the manifest and never used as a limit on their own. Extraction does
 * not use ZipArchive::extractTo(): each entry is looked up by position, streamed with a hard byte limit, hashed while it
 * is written and compared with the manifest before the next one starts.
 *
 * Every refusal is a short stable code; the caller maps it to words.
 */
final class ReleasePackage
{
    /**
     * Limits that keep a hostile or damaged zip from using up the disk or the request.
     *
     * @var array{max_zip_bytes:int, max_entries:int, max_file_bytes:int, max_total_bytes:int, max_ratio:int, ratio_floor_bytes:int}
     */
    public const DEFAULT_LIMITS = [
        'max_zip_bytes' => 100 * 1024 * 1024,
        'max_entries' => ReleaseSignature::MAX_FILES + 2,
        'max_file_bytes' => 20 * 1024 * 1024,
        'max_total_bytes' => 250 * 1024 * 1024,
        // Real source files compress 3-10 times; anything past this ratio on a sizeable entry is not source code.
        'max_ratio' => 100,
        'ratio_floor_bytes' => 262144,
    ];

    public const MANIFEST = 'manifest.json';
    public const SIGNATURE = 'manifest.sig';

    /** Written last into the staging folder; its presence means the unpacking finished and its content names the manifest. */
    public const COMPLETE_MARKER = '.complete';

    private const MAX_SIGNATURE_BYTES = 256;
    private const S_IFMT = 0170000;
    private const S_IFREG = 0100000;

    /**
     * @param array<string,int>|null $limits overrides for DEFAULT_LIMITS (tests use small ones)
     *
     * @return array{ok:bool, code:?string, detail:?string, manifest:?array<string,mixed>, manifest_bytes:?string, signature:?string}
     */
    public static function verify(string $zipPath, ?array $limits = null): array
    {
        $limits = self::limits($limits);
        if (!class_exists(ZipArchive::class)) {
            return self::fail('no_zip_extension', 'the zip extension is not available');
        }
        clearstatcache(true, $zipPath);
        $size = @filesize($zipPath);
        if ($size === false || $size < 22 || $size > $limits['max_zip_bytes']) {
            return self::fail('too_large', 'the file is missing, empty or larger than any release');
        }

        $zip = new ZipArchive();
        $opened = $zip->open($zipPath, ZipArchive::RDONLY | ZipArchive::CHECKCONS);
        if ($opened !== true) {
            return self::fail('not_a_zip', 'the file is not a readable zip (code ' . (string) $opened . ')');
        }

        try {
            $entries = self::entries($zip, $limits);
            if (!$entries['ok']) {
                return self::fail((string) $entries['code'], (string) $entries['detail']);
            }
            $byName = $entries['by_name'];
            if (!isset($byName[self::MANIFEST], $byName[self::SIGNATURE])) {
                return self::fail('no_manifest', 'the zip has no manifest.json or manifest.sig');
            }
            if ($byName[self::MANIFEST]['size'] > ReleaseSignature::MAX_MANIFEST_BYTES || $byName[self::SIGNATURE]['size'] > self::MAX_SIGNATURE_BYTES) {
                return self::fail('bad_manifest', 'the manifest or its signature is larger than any real one');
            }

            $manifestBytes = self::readEntry($zip, $byName[self::MANIFEST]['index'], $byName[self::MANIFEST]['size']);
            $signature = self::readEntry($zip, $byName[self::SIGNATURE]['index'], $byName[self::SIGNATURE]['size']);
            if ($manifestBytes === null || $signature === null) {
                return self::fail('bad_manifest', 'the manifest could not be read');
            }

            $checked = ReleaseSignature::verify($manifestBytes, $signature);
            if (!$checked['ok'] || $checked['manifest'] === null) {
                return self::fail('bad_signature', (string) $checked['error']);
            }
            $manifest = $checked['manifest'];

            $structure = self::matchManifest($byName, $manifest, $limits);
            if ($structure !== null) {
                return self::fail('entry_mismatch', $structure);
            }

            return ['ok' => true, 'code' => null, 'detail' => null, 'manifest' => $manifest, 'manifest_bytes' => $manifestBytes, 'signature' => trim($signature)];
        } finally {
            $zip->close();
        }
    }

    /**
     * Unpacks every update file (ReleaseSignature::isUpdaterPath) into $stagingDir, which is emptied first and removed
     * again if anything fails. Install-only files are signed but are not needed by an update and are skipped.
     * $root is the folder $stagingDir must sit strictly inside; it guards every deletion.
     *
     * @param array<string,mixed>    $manifest       a manifest returned by verify() for this same zip
     * @param array<string,int>|null $limits
     *
     * @return array{ok:bool, code:?string, detail:?string, files:int, bytes:int}
     */
    public static function extract(string $zipPath, array $manifest, string $manifestBytes, string $signature, string $stagingDir, string $root, ?array $limits = null): array
    {
        $limits = self::limits($limits);
        $empty = static fn (string $code, string $detail): array => ['ok' => false, 'code' => $code, 'detail' => $detail, 'files' => 0, 'bytes' => 0];

        if (!self::isStrictlyInside($stagingDir, $root, false)) {
            return $empty('unsafe_target', 'the staging folder is not inside the updates folder');
        }
        if (!self::removeTree($stagingDir, $root)) {
            return $empty('io', 'the old staging folder could not be removed');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            return $empty('not_a_zip', 'the file is not a readable zip');
        }

        $files = 0;
        $bytes = 0;
        try {
            $entries = self::entries($zip, $limits);
            if (!$entries['ok']) {
                return $empty((string) $entries['code'], (string) $entries['detail']);
            }
            $mismatch = self::matchManifest($entries['by_name'], $manifest, $limits);
            if ($mismatch !== null) {
                return $empty('entry_mismatch', $mismatch);
            }
            if (!@mkdir($stagingDir, 0755, true) && !is_dir($stagingDir)) {
                return $empty('io', 'the staging folder could not be created');
            }

            /** @var array<string,array{sha256:string,size:int}> $listed */
            $listed = $manifest['files'];
            foreach ($listed as $path => $expected) {
                $path = (string) $path;
                if (!ReleaseSignature::isUpdaterPath($path)) {
                    continue;
                }
                $written = self::writeEntry($zip, $entries['by_name'][$path]['index'], $stagingDir . '/' . $path, $stagingDir, $expected['size'], $expected['sha256']);
                if ($written !== null) {
                    self::removeTree($stagingDir, $root);

                    return $empty($written[0], $written[1] . ' (' . $path . ')');
                }
                $files++;
                $bytes += $expected['size'];
            }

            $done = @file_put_contents($stagingDir . '/' . self::MANIFEST, $manifestBytes) !== false
                && @file_put_contents($stagingDir . '/' . self::SIGNATURE, $signature . "\n") !== false
                && @file_put_contents($stagingDir . '/' . self::COMPLETE_MARKER, hash('sha256', $manifestBytes)) !== false;
            if (!$done) {
                self::removeTree($stagingDir, $root);

                return $empty('io', 'the staging folder could not be completed');
            }
        } finally {
            $zip->close();
        }

        return ['ok' => true, 'code' => null, 'detail' => null, 'files' => $files, 'bytes' => $bytes];
    }

    /**
     * True when $stagingDir holds a finished unpacking of the manifest with this exact content.
     */
    public static function isStaged(string $stagingDir, string $manifestBytes): bool
    {
        $marker = @file_get_contents($stagingDir . '/' . self::COMPLETE_MARKER);

        return is_string($marker) && hash_equals(hash('sha256', $manifestBytes), trim($marker));
    }

    /**
     * Removes $path and everything below it, but only when it is strictly inside $root. Symbolic links are removed as
     * links and never followed. A path that is already gone counts as removed.
     */
    public static function removeTree(string $path, string $root): bool
    {
        if ($path === '' || $root === '') {
            return false;
        }
        if (!file_exists($path) && !is_link($path)) {
            return true;
        }
        if (!self::isStrictlyInside($path, $root, true)) {
            return false;
        }
        if (is_link($path) || is_file($path)) {
            return @unlink($path);
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            $ok = ($item->isDir() && !$item->isLink()) ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
            if (!$ok) {
                return false;
            }
        }

        return @rmdir($path);
    }

    /**
     * @param array<string,int>|null $limits
     *
     * @return array{max_zip_bytes:int, max_entries:int, max_file_bytes:int, max_total_bytes:int, max_ratio:int, ratio_floor_bytes:int}
     */
    private static function limits(?array $limits): array
    {
        return array_merge(self::DEFAULT_LIMITS, $limits ?? []);
    }

    /**
     * Reads the zip directory and refuses anything that is not a plain, unencrypted, regular-file entry with a unique
     * name and a believable size.
     *
     * @param array{max_zip_bytes:int, max_entries:int, max_file_bytes:int, max_total_bytes:int, max_ratio:int, ratio_floor_bytes:int} $limits
     *
     * @return array{ok:bool, code:?string, detail:?string, by_name:array<string,array{index:int,size:int}>}
     */
    private static function entries(ZipArchive $zip, array $limits): array
    {
        $bad = static fn (string $code, string $detail): array => ['ok' => false, 'code' => $code, 'detail' => $detail, 'by_name' => []];

        if ($zip->numFiles < 1 || $zip->numFiles > $limits['max_entries']) {
            return $bad('unsafe_entry', 'the zip has no entries or too many');
        }

        $byName = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i, ZipArchive::FL_UNCHANGED);
            if ($stat === false) {
                return $bad('not_a_zip', 'an entry cannot be read');
            }
            $name = (string) $stat['name'];
            $size = (int) $stat['size'];

            if (isset($byName[$name])) {
                return $bad('unsafe_entry', 'the zip contains the same name twice');
            }
            if ($name === '' || str_ends_with($name, '/') || !ReleaseSignature::isSafePath($name)) {
                return $bad('unsafe_entry', 'the zip contains an entry with an unsafe name');
            }
            if ((int) $stat['encryption_method'] !== 0) {
                return $bad('unsafe_entry', 'the zip contains an encrypted entry');
            }
            if (!in_array((int) $stat['comp_method'], [ZipArchive::CM_STORE, ZipArchive::CM_DEFLATE], true)) {
                return $bad('unsafe_entry', 'the zip uses an unsupported compression method');
            }
            $opsys = 0;
            $attributes = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attributes) && $opsys === ZipArchive::OPSYS_UNIX) {
                $type = ($attributes >> 16) & self::S_IFMT;
                if ($type !== 0 && $type !== self::S_IFREG) {
                    return $bad('unsafe_entry', 'the zip contains a link or special file');
                }
            }
            if ($size < 0 || $size > $limits['max_file_bytes']) {
                return $bad('bomb', 'an entry is larger than any real file');
            }
            $compressed = (int) $stat['comp_size'];
            if ($size > $limits['ratio_floor_bytes'] && $compressed > 0 && intdiv($size, $compressed) > $limits['max_ratio']) {
                return $bad('bomb', 'an entry is compressed far beyond what source files allow');
            }
            $total += $size;
            if ($total > $limits['max_total_bytes']) {
                return $bad('bomb', 'the entries together are larger than any release');
            }

            $byName[$name] = ['index' => $i, 'size' => $size];
        }

        return ['ok' => true, 'code' => null, 'detail' => null, 'by_name' => $byName];
    }

    /**
     * The zip must contain exactly the files the signed manifest lists, with the sizes it lists, plus the two manifest
     * files.
     *
     * @param array<string,array{index:int,size:int}> $byName
     * @param array<string,mixed>                      $manifest
     * @param array<string,int>                        $limits
     */
    private static function matchManifest(array $byName, array $manifest, array $limits): ?string
    {
        $listed = is_array($manifest['files'] ?? null) ? $manifest['files'] : [];
        if (count($byName) !== count($listed) + 2) {
            return 'the zip does not contain exactly the files the manifest lists';
        }
        $total = 0;
        foreach ($listed as $path => $entry) {
            $path = (string) $path;
            if (!isset($byName[$path])) {
                return 'a file listed in the manifest is missing from the zip';
            }
            if ($byName[$path]['size'] !== $entry['size']) {
                return 'a file in the zip has a different size than the manifest says';
            }
            if ($entry['size'] > $limits['max_file_bytes']) {
                return 'the manifest lists a file larger than any real file';
            }
            $total += $entry['size'];
        }
        if ($total > $limits['max_total_bytes']) {
            return 'the manifest lists more data than any release';
        }

        return null;
    }

    private static function readEntry(ZipArchive $zip, int $index, int $size): ?string
    {
        $stream = $zip->getStreamIndex($index);
        if ($stream === false) {
            return null;
        }
        $data = '';
        while (!feof($stream) && strlen($data) <= $size) {
            $chunk = fread($stream, 65536);
            if ($chunk === false || $chunk === '') {
                break;
            }
            $data .= $chunk;
        }
        fclose($stream);

        return strlen($data) === $size ? $data : null;
    }

    /**
     * Streams one entry to $target. At most $size + 1 bytes are read, so an entry that is longer than it declared is
     * caught instead of filling the disk.
     *
     * @return array{0:string,1:string}|null a code and a detail on failure
     */
    private static function writeEntry(ZipArchive $zip, int $index, string $target, string $stagingDir, int $size, string $sha256): ?array
    {
        $folder = dirname($target);
        if (!is_dir($folder) && !@mkdir($folder, 0755, true) && !is_dir($folder)) {
            return ['io', 'a folder could not be created'];
        }
        $realFolder = realpath($folder);
        $realStaging = realpath($stagingDir);
        if ($realFolder === false || $realStaging === false || !str_starts_with($realFolder . '/', $realStaging . '/')) {
            return ['unsafe_target', 'a folder resolved outside the staging folder'];
        }

        $in = $zip->getStreamIndex($index);
        if ($in === false) {
            return ['not_a_zip', 'an entry cannot be read'];
        }
        $out = @fopen($target, 'xb');
        if ($out === false) {
            fclose($in);

            return ['io', 'a file could not be created'];
        }

        $hash = hash_init('sha256');
        $written = 0;
        $failed = null;
        while (!feof($in)) {
            $chunk = fread($in, 65536);
            if ($chunk === false) {
                $failed = ['not_a_zip', 'an entry cannot be read'];
                break;
            }
            if ($chunk === '') {
                continue;
            }
            $written += strlen($chunk);
            if ($written > $size) {
                $failed = ['bomb', 'an entry is longer than the manifest says'];
                break;
            }
            hash_update($hash, $chunk);
            if (fwrite($out, $chunk) !== strlen($chunk)) {
                $failed = ['io', 'the disk is full or not writable'];
                break;
            }
        }
        fclose($in);
        if (!fclose($out) && $failed === null) {
            $failed = ['io', 'a file could not be closed'];
        }

        if ($failed === null && $written !== $size) {
            $failed = ['entry_mismatch', 'an entry is shorter than the manifest says'];
        }
        if ($failed === null && !hash_equals($sha256, hash_final($hash))) {
            $failed = ['hash_mismatch', 'a file does not match the checksum in the manifest'];
        }
        if ($failed !== null) {
            @unlink($target);

            return $failed;
        }
        @chmod($target, 0644);

        return null;
    }

    /**
     * Whether $path lies below $root (never equal to it). With $mustExist false the path itself may not exist yet; its
     * nearest existing parent is resolved instead.
     */
    private static function isStrictlyInside(string $path, string $root, bool $mustExist): bool
    {
        $realRoot = realpath($root);
        if ($realRoot === false || $path === '' || $root === '') {
            return false;
        }
        if (preg_match('#(^|/)\.\.(/|$)#', $path) === 1) {
            return false;
        }
        if (is_link($path)) {
            // A link is deleted as a link, so only the folder that holds it needs to be inside the root.
            $real = realpath(dirname($path));

            return $real !== false && ($real === $realRoot || str_starts_with($real . '/', $realRoot . '/'));
        }
        $real = realpath($path);
        if ($real === false) {
            if ($mustExist) {
                return false;
            }
            $parent = realpath(dirname($path));
            if ($parent === false) {
                return false;
            }

            return ($parent === $realRoot || str_starts_with($parent . '/', $realRoot . '/')) && basename($path) !== '' && basename($path) !== '..';
        }

        return $real !== $realRoot && str_starts_with($real, $realRoot . '/');
    }

    /**
     * @return array{ok:false, code:string, detail:string, manifest:null, manifest_bytes:null, signature:null}
     */
    private static function fail(string $code, string $detail): array
    {
        return ['ok' => false, 'code' => $code, 'detail' => $detail, 'manifest' => null, 'manifest_bytes' => null, 'signature' => null];
    }
}
