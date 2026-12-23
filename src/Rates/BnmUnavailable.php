<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Rates;

use RuntimeException;

/** BNM did not answer, or its answer could not be understood. */
final class BnmUnavailable extends RuntimeException {}
