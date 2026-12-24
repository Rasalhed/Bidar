<?php
declare(strict_types=1);

// Reader for the sealed credential saved by the existing /API form.
namespace BidarKey;

function installed(string $home): bool
{
    $path = $home . '/data/bidar-openai';
    return file_exists($path) || is_link($path);
}

function read_key(string $home): string
{
    if (!installed($home) || !function_exists('sodium_crypto_secretbox_open')) return '';
    $dir = $home . '/data/bidar-openai';
    if (is_link(dirname($dir)) || !is_dir($dir)) return '';
    foreach ([$dir, "$dir/wrap", "$dir/sealed"] as $file) {
        $mode = @fileperms($file);
        if ($mode === false || ($mode & 0077) || is_link($file)) return '';
    }
    $wrap = @file_get_contents("$dir/wrap");
    $raw = @file_get_contents("$dir/sealed");
    $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
    if (!is_string($wrap) || strlen($wrap) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES
        || !is_string($raw) || strlen($raw) <= $n + SODIUM_CRYPTO_SECRETBOX_MACBYTES) return '';
    $key = sodium_crypto_secretbox_open(substr($raw, $n), substr($raw, 0, $n), $wrap);
    return $key === false ? '' : $key;
}
