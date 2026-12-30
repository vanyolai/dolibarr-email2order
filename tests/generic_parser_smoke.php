<?php
/**
 * An unknown message must stay "unsupported" and never yield order lines.
 *
 * Usage: php tests/generic_parser_smoke.php
 */

/** Stand-in for the Dolibarr helper: loads a file of this module. */
function dol_include_once(string $path)
{
	return include_once dirname(__DIR__).substr($path, strlen('/email2order'));
}

require_once dirname(__DIR__).'/class/parser/email2orderparserinterface.class.php';
require_once dirname(__DIR__).'/class/parser/genericemail2orderparser.class.php';

$failures = 0;

/** @param mixed $expected @param mixed $actual */
function expectSame($expected, $actual, string $what): void
{
	global $failures;
	if ($expected !== $actual) {
		$failures++;
		fwrite(STDERR, $what.': expected '.var_export($expected, true).', got '.var_export($actual, true).PHP_EOL);
	}
}

$parser = new GenericEmail2OrderParser();
$result = $parser->parse(array(
	'subject' => 'Fwd: Visszaigazolás: AB-12345',
	'body' => "Feladó: Minta Kft. <Rendeles@Example.com>\nKöszönjük a rendelését.\n10 db minta termék, 1 000 Ft",
	'header' => '',
	'from' => 'kolléga@example.org',
));
expectSame('unsupported', $parser->getName(), 'Parser of an unknown forwarded message');
expectSame(array(), $result['lines'], 'Lines of an unknown message');
expectSame('AB-12345', $result['supplier_reference'], 'Supplier reference');
expectSame('rendeles@example.com', $result['original_sender_email'], 'Original sender');

$result = $parser->parse(array('subject' => 'Hírlevél', 'body' => 'Rendelés most kedvezménnyel!', 'header' => ''));
expectSame('unsupported', $parser->getName(), 'Parser of a newsletter');
expectSame(array(), $result['lines'], 'Lines of a newsletter');
expectSame('', $result['supplier_reference'], 'A word without a digit is not a reference');
expectSame('', $result['original_sender_email'], 'Sender of a message without forwarded headers');

if ($failures > 0) {
	exit(1);
}
echo 'Email2Order generic parser smoke test: OK'.PHP_EOL;
