<?php

namespace App\Analysis\Exceptions;

use RuntimeException;

/**
 * Параметры правила в базе не подходят детектору (например, правило поменяли в обход формы).
 */
final class InvalidRuleConfigurationException extends RuntimeException {}
