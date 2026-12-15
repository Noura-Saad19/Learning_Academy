<?php

namespace App\Rules;

use App\Models\Category;
use Illuminate\Contracts\Validation\Rule;

/**
 * A price inside the range its category allows.
 *
 * The academy sets a minimum and a maximum per category because the trainer sets
 * the price: without a floor a price of one pound would take the academy's share
 * to almost nothing, and without a ceiling the academy would be selling places it
 * cannot deliver. The rule is server-side, so a form that has been edited in the
 * browser is held to the same range as one that was not.
 *
 * The refusal names the range the academy allows, in the reader's language,
 * because "the price is wrong" tells nobody what to type instead.
 */
class PriceWithinCategoryRange implements Rule
{
    /**
     * @var int|null
     */
    private $categoryId;

    /**
     * @param  int|null  $categoryId  The category the price belongs to. Taken
     *                                from the request when the form carries it.
     */
    public function __construct($categoryId)
    {
        $this->categoryId = $categoryId === null || $categoryId === '' ? null : (int) $categoryId;
    }

    public function passes($attribute, $value): bool
    {
        if ($this->categoryId === null || $value === null || $value === '') {
            return true;
        }

        $category = Category::find($this->categoryId);

        // A category that does not exist is the exists rule's complaint, not
        // this one's: two messages for one mistake help nobody.
        if ($category === null) {
            return true;
        }

        return $category->allowsPrice($value);
    }

    public function message(): string
    {
        $category = $this->categoryId === null ? null : Category::find($this->categoryId);
        $range = $category === null ? null : $category->priceRangeSentence();

        return $range === null
            ? __('courses.price_range_unknown')
            : __('courses.price_out_of_range', ['range' => $range]);
    }
}
