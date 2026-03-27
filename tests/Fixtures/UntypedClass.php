<?php

namespace App\Legacy;

class UntypedClass
{
    public function doSomething($input)
    {
        return $input;
    }

    public function process($a, $b, $c)
    {
        return [$a, $b, $c];
    }
}
