<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A generated preview no longer matches the Calendar. Callers surface a
 * friendly message and a reload path instead of writing anything.
 */
class PlannerConflictException extends RuntimeException {}
