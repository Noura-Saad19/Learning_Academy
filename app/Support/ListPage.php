<?php

namespace App\Support;

/**
 * How many rows an admin list shows before it pages. One number for every
 * table, so the queues and the four management lists cannot drift apart.
 */
class ListPage
{
    public const SIZE = 15;
}
