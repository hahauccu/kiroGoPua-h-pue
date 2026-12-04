<?php

namespace Tests\Support;

use RuntimeException;

/** Thrown when a property does not hold; the message says how to reproduce it. */
final class PropertyFailed extends RuntimeException {}
