<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function back(string $msg, string $type = 'success')
    {
        return back()->with($type, $msg);
    }
}
