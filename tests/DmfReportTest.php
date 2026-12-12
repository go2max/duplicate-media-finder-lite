<?php
use PHPUnit\Framework\TestCase;

final class DmfReportTest extends TestCase {

	public function test_rank_puts_most_used_copy_first() {
		$rows = DMF_Report::rank(
			array(
				array( 'id' => 10, 'usage' => 0 ),
				array( 'id' => 12, 'usage' => 3 ),
				array( 'id' => 11, 'usage' => 1 ),
			)
		);
		$this->assertSame( array( 12, 11, 10 ), array_column( $rows, 'id' ) );
	}

	public function test_rank_breaks_ties_by_oldest_id() {
		$rows = DMF_Report::rank(
			array(
				array( 'id' => 30, 'usage' => 2 ),
				array( 'id' => 7, 'usage' => 2 ),
				array( 'id' => 15, 'usage' => 2 ),
			)
		);
		$this->assertSame( array( 7, 15, 30 ), array_column( $rows, 'id' ) );
	}

	public function test_csv_cell_neutralises_formula_prefixes() {
		$this->assertSame( "'=HYPERLINK(\"http://evil\")", DMF_Report::csv_cell( '=HYPERLINK("http://evil")' ) );
		$this->assertSame( "'+1+1", DMF_Report::csv_cell( '+1+1' ) );
		$this->assertSame( "'-2+3", DMF_Report::csv_cell( '-2+3' ) );
		$this->assertSame( "'@SUM(A1)", DMF_Report::csv_cell( '@SUM(A1)' ) );
		$this->assertSame( "'\tcmd", DMF_Report::csv_cell( "\tcmd" ) );
	}

	public function test_csv_cell_leaves_normal_values_alone() {
		$this->assertSame( 'Team photo 2025', DMF_Report::csv_cell( 'Team photo 2025' ) );
		$this->assertSame( 'REVIEW ONLY', DMF_Report::csv_cell( 'REVIEW ONLY' ) );
		$this->assertSame( '', DMF_Report::csv_cell( '' ) );
		$this->assertSame( 42, DMF_Report::csv_cell( 42 ) );
	}

	public function test_summary_counts_groups_copies_and_reclaimable_bytes() {
		$groups = array(
			array( 'rows' => array( array( 'size' => 100 ), array( 'size' => 100 ), array( 'size' => 100 ) ) ),
			array( 'rows' => array( array( 'size' => 50 ), array( 'size' => 50 ) ) ),
		);
		$this->assertSame(
			array( 'groups' => 2, 'files' => 5, 'extra_copies' => 3, 'extra_bytes' => 250 ),
			DMF_Report::summary( $groups )
		);
	}

	public function test_summary_of_no_groups_is_all_zero() {
		$this->assertSame(
			array( 'groups' => 0, 'files' => 0, 'extra_copies' => 0, 'extra_bytes' => 0 ),
			DMF_Report::summary( array() )
		);
	}
}
