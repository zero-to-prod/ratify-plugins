<?php

namespace Fixtures\NoConfigRule\Edges;

final class Config
{
    public static function from(string $value): string
    {
        return $value;
    }
}

final class Reader
{
    /** @var \ArrayObject<string, mixed> */
    public \ArrayObject $app;

    /** @param  array<string, string>  $options */
    public function reads(array $options): void
    {
        $options['config'];
        Config::from('a');
        $this->app['config']; // report
        app()['config']; // report
        \Config::get('app.name'); // report
        Config('app.name'); // report
        app()->get('config'); // report
        $this->app->get('other');
        collect()->get('config');
        $this->app->config();
    }
}
