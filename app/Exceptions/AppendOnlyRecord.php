<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Something tried to change or remove a record that may only be written once.
 *
 * The audit log is the case this exists for. Its rows are the account of what
 * happened, so a row that can be rewritten is not an account of anything: the
 * model refuses the change instead of letting a future screen quietly offer one.
 */
class AppendOnlyRecord extends RuntimeException
{
    public static function cannotBeChanged(): self
    {
        return new self('This record is append-only: it can be written, never changed.');
    }

    public static function cannotBeRemoved(): self
    {
        return new self('This record is append-only: it can be written, never removed.');
    }
}
