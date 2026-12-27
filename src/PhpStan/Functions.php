<?php

namespace Zerotoprod\RatifyPlugins\PhpStan;

/** What more than one rule knows of the functions of PHP. */
final readonly class Functions
{
    /** Those that reach outside the application. */
    public const array io = [
        'file', 'file_exists', 'file_get_contents', 'file_put_contents', 'fopen', 'fwrite', 'fputs', 'readfile', 'is_file', 'is_dir', 'is_link',
        'is_readable', 'is_writable', 'is_executable', 'stat', 'filesize', 'filemtime', 'realpath', 'touch', 'unlink', 'mkdir', 'rmdir', 'rename',
        'copy', 'symlink', 'chmod', 'tempnam', 'tmpfile', 'glob', 'scandir', 'opendir', 'fsockopen', 'stream_socket_client', 'getenv', 'putenv',
        'mail', 'exec', 'shell_exec', 'system', 'passthru', 'popen', 'proc_open', 'curl_exec', 'curl_multi_exec',
    ];
}
