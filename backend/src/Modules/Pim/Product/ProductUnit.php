<?php declare(strict_types=1);

namespace App\Modules\Pim\Product;

enum ProductUnit: int
{
    case NONE = 0;
    case STK = 1;
    case CRATE = 2;
    case BOTTLE = 3;
    case PACK = 4;
}