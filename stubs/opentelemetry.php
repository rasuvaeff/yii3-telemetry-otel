<?php

declare(strict_types=1);

/*
 * Psalm-only stub: open-telemetry/api leaves these getters unannotated, so
 * Psalm treats each call as impure (including write-refs) and the adapter
 * cannot meet the capabilities yii3-telemetry declares on
 * SpanInterface::getTraceContext() and TracerInterface::currentSpan()/getContext().
 * The declarations below state what the methods actually do: the span-context
 * getters read the object's own state, Span::getCurrent() reads the ambient
 * context storage. A stub replaces the whole type, so type headers must match
 * the vendor's (SpanInterface extends ImplicitContextKeyedInterface).
 */

namespace OpenTelemetry\API\Trace;

use OpenTelemetry\Context\ImplicitContextKeyedInterface;

interface SpanInterface extends ImplicitContextKeyedInterface
{
    /**
     * @psalm-capabilities read-props
     */
    public function getContext(): SpanContextInterface;
}

interface SpanContextInterface
{
    /**
     * @psalm-capabilities read-props
     */
    public function getTraceFlags(): int;

    /**
     * @psalm-capabilities read-props
     */
    public function getTraceState(): ?TraceStateInterface;

    /**
     * @psalm-capabilities read-props
     */
    public function isValid(): bool;
}

interface TraceStateInterface
{
    /**
     * @psalm-capabilities read-props
     */
    public function toString(?int $limit = null): string;
}

abstract class Span implements SpanInterface
{
    /**
     * @psalm-capabilities read-props|read-globals
     */
    final public static function getCurrent(): SpanInterface {}
}
