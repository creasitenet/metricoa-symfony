# Changelog

All notable changes to this package are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and [Semantic Versioning](https://semver.org/).

## [0.1.0] - 2026-12-13

### Added

- Symfony bundle with an auto-configured public `metricoa` service.
- Buffered `track()` API flushed on `kernel.terminate`.
- Batch ingest with a bounded in-memory retry buffer.
- Unit and functional tests for payload, client, manager, listener and container wiring.
