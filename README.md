# Zerotoprod\RatifyPlugins

![](art/logo.png)

[![Repo](https://img.shields.io/badge/github-gray?logo=github)](https://github.com/zero-to-prod/ratify-plugins)
[![GitHub Actions Workflow Status](https://img.shields.io/github/actions/workflow/status/zero-to-prod/ratify-plugins/test.yml?label=test)](https://github.com/zero-to-prod/ratify-plugins/actions)
[![GitHub Actions Workflow Status](https://img.shields.io/github/actions/workflow/status/zero-to-prod/ratify-plugins/backwards_compatibility.yml?label=backwards_compatibility)](https://github.com/zero-to-prod/ratify-plugins/actions)
[![Packagist Downloads](https://img.shields.io/packagist/dt/zero-to-prod/ratify-plugins?color=blue)](https://packagist.org/packages/zero-to-prod/ratify-plugins/stats)
[![php](https://img.shields.io/packagist/php-v/zero-to-prod/ratify-plugins.svg?color=purple)](https://packagist.org/packages/zero-to-prod/ratify-plugins/stats)
[![Packagist Version](https://img.shields.io/packagist/v/zero-to-prod/ratify-plugins?color=f28d1a)](https://packagist.org/packages/zero-to-prod/ratify-plugins)
[![License](https://img.shields.io/packagist/l/zero-to-prod/ratify-plugins?color=pink)](https://github.com/zero-to-prod/ratify-plugins/blob/main/LICENSE.md)
[![wakatime](https://wakatime.com/badge/github/zero-to-prod/ratify-plugins.svg)](https://wakatime.com/badge/github/zero-to-prod/ratify-plugins)
[![Hits-of-Code](https://hitsofcode.com/github/zero-to-prod/ratify-plugins?branch=main)](https://hitsofcode.com/github/zero-to-prod/ratify-plugins/view?branch=main)

## Contents

- [Introduction](#introduction)
- [Requirements](#requirements)
- [Installation](#installation)
- [Documentation Publishing](#documentation-publishing)
    - [Automatic Documentation Publishing](#automatic-documentation-publishing)
- [Usage](#usage)
- [Local Development](./LOCAL_DEVELOPMENT.md)
- [Contributing](#contributing)

## Introduction

Plugins for the ratify verification framework

## Requirements

- PHP 7.1 or higher.

## Installation

Install `Zerotoprod\RatifyPlugins` via [Composer](https://getcomposer.org/):

```bash
composer require zero-to-prod/ratify-plugins
```

This will add the package to your project’s dependencies and create an autoloader entry for it.

## Documentation Publishing

You can publish this README to your local documentation directory.

This can be useful for providing documentation for AI agents.

This can be done using the included script:

```bash
# Publish to default location (./docs/zero-to-prod/ratify-plugins)
vendor/bin/zero-to-prod-ratify-plugins

# Publish to custom directory
vendor/bin/zero-to-prod-ratify-plugins /path/to/your/docs
```

#### Automatic Documentation Publishing

You can automatically publish documentation by adding the following to your `composer.json`:

```json
{
  "scripts": {
    "post-install-cmd": [
      "zero-to-prod-ratify-plugins"
    ],
    "post-update-cmd": [
      "zero-to-prod-ratify-plugins"
    ]
  }
}
```


## Usage



## Contributing

Contributions, issues, and feature requests are welcome!
Feel free to check the [issues](https://github.com/zero-to-prod/ratify-plugins/issues) page if you want to contribute.

1. Fork the repository.
2. Create a new branch (`git checkout -b feature-branch`).
3. Commit changes (`git commit -m 'Add some feature'`).
4. Push to the branch (`git push origin feature-branch`).
5. Create a new Pull Request.
