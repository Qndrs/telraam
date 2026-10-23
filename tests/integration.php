<?php
/** Database integration test against an isolated temporary options table. */
declare(strict_types=1);

$bootstrap = getenv('WP_LOAD_PATH');
if (! $bootstrap || ! is_file($bootstrap)) {
    fwrite(STDERR, "Set WP_LOAD_PATH to a disposable WordPress installation's wp-load.php.\n");
    exit(1);
}
require $bootstrap;
require_once __DIR__ . '/../includes/Api/Client.php';

use Qndrs\TelraamInzicht\Api\Client;

function verify(bool $condition, string $message): void {
    if (! $condition) { throw new RuntimeException($message); }
}

$original = $GLOBALS['wpdb'];
$peer = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
$table = $original->prefix . 'qndrs_telraam_test_' . bin2hex(random_bytes(6));
$original_options = $original->options;
$acquire = new ReflectionMethod(Client::class, 'acquire_request_lease');
$finish = new ReflectionMethod(Client::class, 'finish_request_lease');
$lock = 'qndrs_telraam_inzicht_request_lock';

try {
    verify(false !== $original->query("CREATE TABLE `$table` (option_name VARCHAR(191) NOT NULL PRIMARY KEY, option_value LONGTEXT NOT NULL, autoload VARCHAR(20) NOT NULL)"), 'Cannot create test table');
    $original->options = $peer->options = $table;
    $first = $acquire->invoke(null);
    verify(is_string($first), 'First connection must acquire lease');
    $GLOBALS['wpdb'] = $peer;
    verify(null === $acquire->invoke(null), 'Second connection must be excluded');
    $finish->invoke(null, $first);
    verify(null === $acquire->invoke(null), 'Cooldown must exclude requests');
    usleep(1200000);
    $second = $acquire->invoke(null);
    verify(is_string($second), 'Cooldown must expire');
    $finish->invoke(null, $first);
    verify($second === $peer->get_var($peer->prepare("SELECT option_value FROM `$table` WHERE option_name = %s", $lock)), 'Old owner must not modify a newer lease');
    $peer->query($peer->prepare("UPDATE `$table` SET option_value = %s WHERE option_name = %s", (string) (microtime(true) - 1), $lock));
    $GLOBALS['wpdb'] = $original;
    verify(is_string($acquire->invoke(null)), 'Expired abandoned lease must recover');
    echo "PASS database lease exclusion, cooldown, owner protection and recovery across two connections\n";
} finally {
    $GLOBALS['wpdb'] = $original;
    $original->options = $original_options;
    $original->query("DROP TABLE IF EXISTS `$table`");
    $peer->close();
}
