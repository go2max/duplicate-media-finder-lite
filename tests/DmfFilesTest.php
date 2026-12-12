<?php
use PHPUnit\Framework\TestCase;

final class DmfFilesTest extends TestCase {
	private $base;

	protected function setUp(): void {
		$this->base = sys_get_temp_dir() . '/dmf-test-' . uniqid();
		mkdir( $this->base, 0777, true );
		mkdir( $this->base . '/outside', 0777, true );
	}

	protected function tearDown(): void {
		$this->rrmdir( $this->base );
		$this->rrmdir( dirname( $this->base ) . '/dmf-outside-' . basename( $this->base ) );
	}

	private function rrmdir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		foreach ( scandir( $dir ) as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}
			$path = $dir . '/' . $item;
			is_dir( $path ) && ! is_link( $path ) ? $this->rrmdir( $path ) : unlink( $path );
		}
		rmdir( $dir );
	}

	public function test_within_accepts_file_inside_base() {
		$file = $this->base . '/a.txt';
		file_put_contents( $file, 'hello' );
		$this->assertTrue( DMF_Files::within( $file, $this->base ) );
	}

	public function test_within_rejects_path_traversal_outside_base() {
		$outside = dirname( $this->base ) . '/dmf-outside-' . basename( $this->base );
		mkdir( $outside, 0777, true );
		$file = $outside . '/secret.txt';
		file_put_contents( $file, 'secret' );

		$this->assertFalse( DMF_Files::within( $file, $this->base ) );
	}

	public function test_within_rejects_symlink() {
		$real = $this->base . '/real.txt';
		file_put_contents( $real, 'x' );
		$link = $this->base . '/link.txt';
		if ( ! @symlink( $real, $link ) ) {
			$this->markTestSkipped( 'symlink() not available in this environment' );
		}
		$this->assertFalse( DMF_Files::within( $link, $this->base ) );
	}

	public function test_fingerprint_returns_size_and_sha256() {
		$file = $this->base . '/dup.txt';
		file_put_contents( $file, 'duplicate-content' );

		$fp = DMF_Files::fingerprint( $file, $this->base );

		$this->assertIsArray( $fp );
		$this->assertSame( strlen( 'duplicate-content' ), $fp['size'] );
		$this->assertSame( hash( 'sha256', 'duplicate-content' ), $fp['sha256'] );
	}

	public function test_fingerprint_null_for_unreadable_or_outside_files() {
		$this->assertNull( DMF_Files::fingerprint( $this->base . '/missing.txt', $this->base ) );
	}

	public function test_identical_bytes_produce_identical_fingerprints() {
		$a = $this->base . '/a.bin';
		$b = $this->base . '/b.bin';
		file_put_contents( $a, 'same-bytes' );
		file_put_contents( $b, 'same-bytes' );

		$this->assertSame(
			DMF_Files::fingerprint( $a, $this->base )['sha256'],
			DMF_Files::fingerprint( $b, $this->base )['sha256']
		);
	}

	public function test_within_rejects_empty_path() {
		// realpath( '' ) resolves to the current directory; that must never count as "inside".
		$cwd = getcwd();
		chdir( $this->base );
		try {
			$this->assertFalse( DMF_Files::within( '', $this->base ) );
			$this->assertFalse( DMF_Files::within( false, $this->base ) );
		} finally {
			chdir( $cwd );
		}
	}
}
