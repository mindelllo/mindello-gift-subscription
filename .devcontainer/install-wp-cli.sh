#!/bin/sh
set -eu

wp_cli=/workspace/.devcontainer/bin/wp

if [ -x "$wp_cli" ]; then
	exit 0
fi

mkdir -p /workspace/.devcontainer/bin
curl -fsSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o "$wp_cli"
chmod +x "$wp_cli"
