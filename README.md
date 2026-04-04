# Contributte Probe

AI-friendly inspection commands for Nette applications.

## Installation

```bash
composer require contributte/probe
```

```neon
extensions:
	console: Contributte\Console\DI\ConsoleExtension(%consoleMode%)
	probe: Contributte\Probe\DI\ProbeExtension
```

## Commands

- `probe:capabilities`
- `probe:params`
- `probe:routes` (`probe:router:routes` alias)
- `probe:service` (`probe:services`, `probe:container:service`, `probe:container:services` aliases)
- `probe:robot-loader`
- `probe:messenger`
- `probe:tracy:exception`

All commands default to `--format=json`. Human-friendly table output is available via `--format=table`.

## Configuration

```neon
probe:
	robotLoader:
		directories:
			- %appDir%
			- %rootDir%/src
		excludes:
			- %rootDir%/vendor

	tracy:
		directories:
			- %logDir%
```

If directories are omitted, Probe derives sensible defaults from common Nette parameters such as `%appDir%`, `%rootDir%`, `%srcDir%`, `%tempDir%`, and `%logDir%`.

## Output Contract

Every command returns a stable JSON envelope:

```json
{
	"schema_version": "1.0",
	"command": "probe:routes",
	"generated_at": "2026-04-04T12:00:00+00:00",
	"query": {},
	"meta": {
		"count": 0,
		"sanitized": false,
		"truncated": false,
		"warnings": []
	},
	"data": []
}
```

The first iteration is Nette-first and focuses on safe, read-only inspection. Sensitive parameter values are omitted by default and can be listed as key/type pairs via `probe:params --sensitive`.
