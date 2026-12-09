<?php
/**
 * Dependency-free test runner: `php tests/run.php`.
 * Runs DmfFilesTest.php using a tiny stand-in for PHPUnit's TestCase, so you
 * can test without installing anything. With real PHPUnit, use `phpunit`.
 */
namespace PHPUnit\Framework {
	class SkipException extends \Exception {}
	abstract class TestCase {
		protected function setUp(): void {}
		protected function tearDown(): void {}
		public function __call_setup() { $this->setUp(); }
		public function __call_teardown() { $this->tearDown(); }
		protected function ok( $c, $m ) { if ( ! $c ) { throw new \Exception( 'Assertion failed: ' . $m ); } }
		public function assertTrue( $v ) { $this->ok( true === $v, 'expected true' ); }
		public function assertFalse( $v ) { $this->ok( false === $v, 'expected false' ); }
		public function assertNull( $v ) { $this->ok( null === $v, 'expected null' ); }
		public function assertIsArray( $v ) { $this->ok( is_array( $v ), 'expected array' ); }
		public function assertSame( $a, $b ) { $this->ok( $a === $b, 'values not identical' ); }
		public function markTestSkipped( $m = '' ) { throw new SkipException( $m ); }
	}
}
namespace {
	require __DIR__ . '/bootstrap.php';
	require __DIR__ . '/DmfFilesTest.php';
	$pass = $fail = $skip = 0;
	foreach ( get_class_methods( 'DmfFilesTest' ) as $m ) {
		if ( 0 !== strpos( $m, 'test_' ) ) { continue; }
		$t = new DmfFilesTest();
		$t->__call_setup();
		try { $t->$m(); echo "PASS $m\n"; $pass++; }
		catch ( \PHPUnit\Framework\SkipException $e ) { echo "SKIP $m\n"; $skip++; }
		catch ( \Throwable $e ) { echo "FAIL $m: " . $e->getMessage() . "\n"; $fail++; }
		$t->__call_teardown();
	}
	echo "\n$pass passed, $fail failed, $skip skipped\n";
	exit( $fail ? 1 : 0 );
}
