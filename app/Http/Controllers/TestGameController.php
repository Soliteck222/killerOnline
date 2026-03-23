<?php

namespace App\Http\Controllers;

class TestGameController
{
    public function __invoke()
    {
        return view('test-game');
    }
}

