<?php

namespace App\Exceptions;

use DomainException;

/**
 * A business rule refused the operation. The message is safe to show to the user.
 */
class BusinessRuleException extends DomainException {}
