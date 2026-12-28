<?php
foreach (Illuminate\Support\Facades\DB::select('SHOW COLUMNS FROM stores') as $c) {
    if ($c->Field === 'photo') {
        echo $c->Field . ' => ' . $c->Type . PHP_EOL;
    }
}
