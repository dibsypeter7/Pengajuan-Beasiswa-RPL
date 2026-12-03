#!/usr/bin/env bash
set -euo pipefail
composer lint
composer test
composer build
