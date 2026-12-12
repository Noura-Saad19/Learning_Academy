<?php

namespace App\Rules;

use Illuminate\Validation\Rules\Password as BasePassword;

/**
 * The application's new-password rule.
 *
 * The policy itself is declared once, in AppServiceProvider::boot(), through
 * Password::defaults(): the length, the character classes, the breach check
 * and the byte cap. Every form that sets a password asks for
 * Password::defaults() and gets an instance of this class, so no form can
 * drift away from the others.
 *
 * This class decides only how the policy answers. The sentences are the site's
 * own and follow the language of the page, and a password that breaks several
 * rules at once is told one thing instead of four.
 */
class PasswordPolicy extends BasePassword
{
    /**
     * The shortest password the site accepts. Declared here so the browser
     * check on the student forms reads the same number the server enforces.
     */
    public const MIN_LENGTH = 12;

    /**
     * The most bytes a password may take, or null for no cap.
     *
     * @var int|null
     */
    protected $maxBytes;

    /**
     * Cap the password at a number of bytes.
     *
     * @param  int  $bytes
     * @return $this
     */
    public function maxBytes($bytes)
    {
        $this->maxBytes = (int) $bytes;

        return $this;
    }

    /**
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $this->messages = [];

        $value = (string) $value;

        // bcrypt silently truncates after 72 bytes on older PHP versions, and a
        // null byte would cut the hash short as well. This guard came from the
        // trainer forms and belongs to every password now.
        if (strpos($value, "\0") !== false
            || ($this->maxBytes !== null && strlen($value) > $this->maxBytes)) {
            return $this->failWith(__('validation.password_bytes'));
        }

        // One sentence for the whole shape, the same one the help text under
        // the field uses: a visitor does not need to know which of the rules
        // fell first.
        if (mb_strlen($value) < $this->min
            || ($this->mixedCase && ! preg_match('/(\p{Ll}+.*\p{Lu})|(\p{Lu}+.*\p{Ll})/u', $value))
            || ($this->letters && ! preg_match('/\pL/u', $value))
            || ($this->numbers && ! preg_match('/\pN/u', $value))
            || ($this->symbols && ! preg_match('/\p{Z}|\p{S}|\p{P}/u', $value))) {
            return $this->failWith(__('validation.password_format'));
        }

        // Last, so a password that fails a local rule never costs a round trip
        // to the breach service.
        if ($this->uncompromised && ! (new NotABreachedPassword())->passes($attribute, $value)) {
            return $this->failWith(__('messages.password.breach'));
        }

        return true;
    }

    /**
     * Fail with one sentence, already in the language of the page.
     *
     * The parent's fail() treats its messages as translation keys; these are
     * the translated sentences themselves.
     *
     * @param  string  $message
     * @return bool
     */
    private function failWith($message)
    {
        $this->messages = [$message];

        return false;
    }
}
