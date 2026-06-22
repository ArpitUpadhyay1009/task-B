<?php

return [
    /*
     * The order in which discounts are stacked/applied.
     * 'asc' = smallest discount first, 'desc' = largest discount first.
     */
    'stacking_order' => 'desc',

    /*
     * Maximum total discount percentage that can be applied.
     * e.g. 80 means the final price can never be reduced by more than 80%.
     */
    'max_percentage_cap' => 80,

    /*
     * How to round the final price after discount.
     * Options: 'round', 'floor', 'ceil'
     */
    'rounding' => 'round',

    /*
     * Number of decimal places for rounding.
     */
    'decimal_places' => 2,
];