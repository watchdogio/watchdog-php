<?php
require_once 'Watchdog.php';
$data = json_decode(Watchdog::payload('wd_demo', 'Buy', '/shop', ['size' => 'S']));
assert($data->site === 'wd_demo');
assert($data->events[0]->props->size === 'S');
assert($data->events[0]->path === '/shop');
foreach ([['', '/'], [str_repeat('é', 41), '/'], ['Buy', '/?x']] as [$name, $path]) {
    try {
        Watchdog::payload('wd_demo', $name, $path);
        throw new Exception('Invalid event accepted');
    } catch (InvalidArgumentException $expected) {}
}
