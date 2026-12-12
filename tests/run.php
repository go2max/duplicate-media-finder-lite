<?php
/**
 * Dependency-free test runner: `php tests/run.php`.
 * Runs every tests/*Test.php file using a tiny stand-in for PHPUnit's TestCase, so you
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
	$pass = $fail = $skip = 0;
	foreach ( glob( __DIR__ . '/*Test.php' ) as $file ) {
		require $file;
		$class = basename( $file, '.php' );
		foreach ( get_class_methods( $class ) as $m ) {
			if ( 0 !== strpos( $m, 'test_' ) ) { continue; }
			$t = new $class();
			$t->__call_setup();
			try { $t->$m(); echo "PASS $class::$m\n"; $pass++; }
			catch ( \PHPUnit\Framework\SkipException $e ) { echo "SKIP $class::$m\n"; $skip++; }
			catch ( \Throwable $e ) { echo "FAIL $class::$m: " . $e->getMessage() . "\n"; $fail++; }
			$t->__call_teardown();
		}
	}
	echo "\n$pass passed, $fail failed, $skip skipped\n";
	exit( $fail ? 1 : 0 );
}
