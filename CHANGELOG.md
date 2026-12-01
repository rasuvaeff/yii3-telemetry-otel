# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 1.3.2 — 2026-12-01

- Docs: `examples/05_yii_di.php` runs again. It read `OtelMiddleware`'s DI definition as an array, but since 1.3.0 that definition is a factory closure.
- Psalm 7.24 reported `ImmutableDependency` on `OtelSpan::getTraceContext()` and `OtelTracer::currentSpan()`/`getContext()`: they did not declare the capabilities that yii3-telemetry 1.3.1 declares on its interfaces. They now carry `@psalm-capabilities`, and `stubs/opentelemetry.php` declares the capabilities of the open-telemetry/api getters they call. No runtime change.

## 1.3.1 — 2026-11-01

- **Fixed.** With `captureRequestParams` on, a request with numeric parameter keys (`?0=a`, a form body or a JSON list body such as `["x","y"]`) no longer throws a `TypeError` from `OtelMiddleware::process()`: the keys are recorded as `http.request.param.0`, `http.request.param.1`, and a string `requestParamAllowlist` entry such as `'0'` matches them. Fixes #37.
- Mutation testing now counts uncovered code (`--with-uncovered`, template mutator settings): overall MSI 94% against `minMsi` 85. Added `OtelMiddleware` tests for the sample-ratio boundary, query byte limit, parameter limits and allowlist, JSON body handling (case-insensitive content type, non-seekable, exact size limit, empty and scalar bodies, rewind), case-insensitive nested masking and value truncation. No src changes.

## 1.3.0 — 2026-10-31

- **Added.** `OtelMiddleware` `sampleRatio` (params `sample_ratio`, default
  `1.0`): head sampling decided before any OpenTelemetry work for requests
  without an incoming `traceparent`; a dropped request passes straight through
  (no span, no context scope, no flush registration). Requests carrying
  `traceparent` still reach the SDK sampler (#34).
- **Changed.** A request without `traceparent` no longer extracts and
  activates an (empty) context scope (#34).
- Benchmark `middlewareUnsampledRequest` added (in-process: ~11 µs with an
  always-off SDK sampler, ~0.4 µs with `sampleRatio: 0.0`).

## 1.2.2 — 2026-10-17

- **Fixed.** Every request's spans are flushed at its own end on persistent
  worker runtimes (#29). A shutdown function registered once, at provider
  build, is cleared with the request that registered it on Rapira's HTTP
  worker and FrankenPHP worker mode — the hook fired after the first request
  only, and every later span waited in the `BatchSpanProcessor` queue until
  it filled (512 by default; a PHP worker has no timer, so
  `scheduled_delay_ms` does not help). `OtelMiddleware` now re-registers the
  flush on every request — the middleware is the code that knows a request
  started. The boot-time registration still covers console commands and apps
  that run no middleware; php-fpm behaviour is unchanged; `fastcgi_finish_request()`
  keeps running before the flush. The di-web wiring resolves the hook lazily,
  gated on `register_shutdown_flush` AND `enabled` — nothing OTel is built
  when the SDK is off. `yiisoft/di` `^1.4` added to require-dev for the
  container-backed `ConfigWiringTest`.

## 1.2.1 — 2026-10-17

### Fixed

- **The `register_shutdown_flush` hook no longer closes the span processor
  after request 1 (#26).** Shutdown functions run **after every request** on
  per-request-shutdown runtimes (Rapira's HTTP worker via `handle_request()`,
  FrankenPHP worker mode); the hook called `$provider->shutdown()`, which sets
  `$this->closed = true` on the span processor — every span of every later
  request was silently dropped, nothing logged. The hook now calls
  `forceFlush()` via the new public `ShutdownFlushHook` callable: the buffered
  batch is exported and the provider stays usable. On php-fpm both behaviours
  recycle with the process, so the change is safe there. Regression test: the
  registered hook is invoked twice with spans in between — the second batch
  must still be exported.

## 1.2.0 — 2026-10-10

- **Added.** Batch span processor controls: `max_queue_size`,
  `max_export_batch_size`, `scheduled_delay_ms`, `export_timeout_ms` and
  `auto_flush` params (each `null` = the `OTEL_BSP_*` env / SDK default),
  plus Fiber context and exception regression tests, a standalone Yii DI
  example, and bounded request query/payload capture. Corrected tracing
  benchmark comparisons and a non-retaining exporter (#20, #21, #22, #23,
  #24).

## 1.1.0 — 2026-10-03

### Added

- `OtlpExporterFactory::create()` takes trailing `float $timeout`, `int $maxRetries`
  and `int $retryDelayMs` (defaults equal the SDK transport defaults: 10 s, 3, 100 ms),
  and the factory accepts an optional `TransportFactoryInterface` in its constructor
  (a test seam). Closes #17.
- Params `timeout` (from `OTEL_EXPORTER_OTLP_TRACES_TIMEOUT`, then
  `OTEL_EXPORTER_OTLP_TIMEOUT`, milliseconds per the OTel spec; invalid → default),
  `max_retries` and `retry_delay_ms`, wired through `config/di.php`.
- README: "Collector down / latency" section (synchronous export, local collector
  agent, short timeout, FPM worker occupancy).
- `ConsoleCommandSpanListener` takes `array $excludedCommands` and is bound in
  `config/di.php` from the new `excluded_commands` param. Closes #18.

### Changed

- **Behaviour change:** `ConsoleCommandSpanListener` no longer opens a root span for
  `queue:listen` and `queue:listen-all` (default `excluded_commands`). A root span
  living for days with every job nested under it was misleading; per-message spans
  should come from queue consume code. Set `excluded_commands` to `[]` to restore
  the old behaviour. Entries match exactly or, ending with `*`, as a prefix.

## 1.0.2 — 2026-07-26

- Rewrite `README.ru.md`. It had been machine-translated: package, class and
  method names were translated as prose, so the document described an API that
  does not exist, and 12 `@@ЛИНИЯ@@` translator artefacts were left in the text.
  The new version mirrors `README.md` section for section, keeping identifiers,
  parameter names and code blocks in English.
- `AGENTS.md`: the "When you finish" checklist now requires `README.ru.md`
  alongside `README.md`, matching the monorepo rule — the omission is how the
  Russian version drifted in the first place.

## 1.0.1 — 2026-07-25

- Correct OTLP receiver guidance: remove the unsupported Buggregator claim and
  add a runnable OTLP smoke script with Tempo/Grafana verification steps.

## 1.0.0 — 2026-07-10

- Semconv span naming: `{method} {http.route}` via `RouteNameResolverInterface`
  (+ `CurrentRouteNameResolver` for `yiisoft/router`); bare `{method}` fallback —
  never the raw path. `http.route` attribute on matched routes.
- `addEvent()` / `startNanos` adapter support (core contract).
- Params toggles: `enabled` (honours `OTEL_SDK_DISABLED`) binds
  `NullTracerProvider` when off; `register_shutdown_flush` (default `true`)
  registers a shutdown flush so php-fpm batch spans are never silently lost;
  `content_type` (honours `OTEL_EXPORTER_OTLP_PROTOCOL`, e.g. `http/json` for
  JSON-only receivers); `excluded_paths` — `OtelMiddleware` skips scrape/probe
  endpoints so Prometheus polling doesn't flood the tracing backend.
- `ConsoleCommandSpanListener` — root span `console <command>` bracketing
  `yiisoft/yii-console` Startup/Shutdown events (activated: instrumentation
  spans become children; cron jobs stop flooding the backend with root-less
  `db.query` traces; non-zero exit code → Error).
- `finish_request_before_flush` (default `true`): the shutdown hook calls
  `fastcgi_finish_request()` before flushing, so the client never waits for
  the OTLP export round-trip (measured ~+100 ms per request without it).
- Request data on the root span: `url.query` (default on, sensitive values
  masked recursively) and opt-in `capture_request_params` —
  `http.request.param.<name>` attributes from query/form/JSON-body parameters
  (sensitive keys `***`, values truncated, bodies over 8 KiB skipped).
- OpenTelemetry traces backend for `rasuvaeff/yii3-telemetry`.
- `OtelTracerProvider` / `OtelTracer` / `OtelSpan` adapt the core facade onto the
  OpenTelemetry SDK (types map field-for-field, no lookup table).
- `OtelTracerProviderFactory` (batch/simple processor + service resource) and
  `OtlpExporterFactory` (OTLP/HTTP exporter).
- `OtelMiddleware` (PSR-15): SERVER root span, incoming W3C context extraction,
  HTTP attributes, 5xx → Error, span end + scope detach in `finally`.
- `TraceContextExtractor` / `TraceContextInjector` bridge core W3C context and
  the OTel context.
- `SpanFlusher` wraps `TracerProvider::forceFlush()` for long-running workers.
- `OtelTracer::startSpan()` — a manual (non-activated) OTel span for split
  begin/end instrumentation, backing the core `TracerInterface::startSpan()`.
- `yiisoft/config` wiring: binds only the core `TracerProviderInterface`.
- `OtelTracerProviderFactory` accepts an explicit sampler; by default the SDK
  `SamplerFactory` applies (`OTEL_TRACES_SAMPLER` / `OTEL_TRACES_SAMPLER_ARG`,
  falling back to `parentbased_always_on`).
- Per-runtime flush recipes documented (php-fpm has no worker-shutdown hook —
  register a per-request shutdown flush or use `batch: false`).
