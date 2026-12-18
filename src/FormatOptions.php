<?php

declare(strict_types=1);

namespace Dynamatic\Jalali;

/**
 * Immutable display configuration passed to Jalali date formatting.
 */
final readonly class FormatOptions
{
    /**
     * @throws \InvalidArgumentException When the locale code is unsupported.
     */
    public function __construct(
        public string $locale = 'fa',
        public bool $persianDigits = false,
        public bool $normalizeOrder = false,
        public bool $kurdishOffset = false,
    ) {
        LocaleNames::months($this->locale);
    }
}
