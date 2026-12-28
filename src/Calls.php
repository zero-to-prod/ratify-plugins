<?php

namespace Zerotoprod\RatifyPlugins;

/** The functions of PHP itself that reach outside, or give another answer each time, for the `calls` of a rule. */
final readonly class Calls
{
    public const array files = [
        'file', 'file_exists', 'file_get_contents', 'file_put_contents', 'fopen', 'fwrite', 'fputs', 'readfile', 'is_file', 'is_dir', 'is_link',
        'is_readable', 'is_writable', 'is_executable', 'stat', 'filesize', 'filemtime', 'realpath', 'touch', 'unlink', 'mkdir', 'rmdir', 'rename',
        'copy', 'symlink', 'chmod', 'tempnam', 'tmpfile', 'glob', 'scandir', 'opendir',
    ];

    /** Other programs, the environment, and the network. */
    public const array processes = [
        'exec', 'shell_exec', 'system', 'passthru', 'popen', 'proc_open', 'getenv', 'putenv',
        'fsockopen', 'stream_socket_client', 'curl_exec', 'curl_multi_exec', 'mail',
    ];

    /** Those that read the time. */
    public const array clock = [
        'time', 'microtime', 'hrtime', 'date', 'gmdate', 'idate', 'getdate', 'localtime', 'mktime', 'gmmktime', 'strtotime',
        'date_create', 'date_create_immutable',
    ];

    public const array random = ['rand', 'mt_rand', 'random_int', 'random_bytes', 'uniqid', 'shuffle', 'str_shuffle', 'array_rand'];
}
