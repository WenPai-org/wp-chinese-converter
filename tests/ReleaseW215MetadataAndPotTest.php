<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Wave 2 W2-15 regression checks for monotonic 1.5.2 version metadata,
 * gettext text-domain discipline, and complete languages/wp-chinese-converter.pot catalog.
 */
final class ReleaseW215MetadataAndPotTest extends TestCase {

	private string $repoRoot;

	protected function setUp(): void {
		$this->repoRoot = dirname( __DIR__ );
	}

	public function testPluginHeaderConstantsAndReadmeAlignTo152(): void {
		$mainPhp = (string) file_get_contents( $this->repoRoot . '/wp-chinese-converter.php' );
		$readme  = (string) file_get_contents( $this->repoRoot . '/readme.txt' );
		$pkgJson = json_decode( (string) file_get_contents( $this->repoRoot . '/package.json' ), true );

		self::assertMatchesRegularExpression( '/^\s*\*\s*Plugin Name:\s*文派译词\s*$/m', $mainPhp );
		self::assertMatchesRegularExpression( '/^\s*\*\s*Version:\s*1\.5\.2\s*$/m', $mainPhp );
		self::assertMatchesRegularExpression( '/^\s*\*\s*Requires at least:\s*6\.3\s*$/m', $mainPhp );
		self::assertMatchesRegularExpression( '/^\s*\*\s*Requires PHP:\s*8\.1\s*$/m', $mainPhp );
		self::assertMatchesRegularExpression( '/^\s*\*\s*Text Domain:\s*wp-chinese-converter\s*$/m', $mainPhp );
		self::assertMatchesRegularExpression( '/^\s*\*\s*Domain Path:\s*\/languages\s*$/m', $mainPhp );
		self::assertMatchesRegularExpression( '/^\s*\*\s*Update URI:\s*https:\/\/updates\.wenpai\.net\s*$/m', $mainPhp );

		self::assertMatchesRegularExpression( '/define\(\s*["\']wpcc_VERSION["\']\s*,\s*["\']1\.5\.2["\']\s*\)/', $mainPhp );
		self::assertMatchesRegularExpression( '/define\(\s*["\']WPCC_VERSION["\']\s*,\s*["\']1\.5\.2["\']\s*\)/', $mainPhp );

		self::assertMatchesRegularExpression( '/^Stable tag:\s*1\.5\.2\s*$/m', $readme );
		self::assertMatchesRegularExpression( '/^== Changelog ==\s+^= 1\.5\.2 =/m', $readme );
		self::assertIsArray( $pkgJson );
		self::assertSame( '1.5.2', $pkgJson['version'] ?? null );
	}

	public function testPotCatalogIsCompleteAlignedAndCleanOfExcludedPaths(): void {
		$potPath = $this->repoRoot . '/languages/wp-chinese-converter.pot';
		self::assertFileExists( $potPath );

		$pot = (string) file_get_contents( $potPath );
		self::assertNotSame( '', trim( $pot ) );
		self::assertStringContainsString( '"Project-Id-Version: 文派译词 1.5.2\n"', $pot );
		self::assertStringContainsString( '"Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/wp-chinese-converter\n"', $pot );
		self::assertStringContainsString( '"X-Domain: wp-chinese-converter\n"', $pot );
		self::assertStringNotContainsString( 'gapp-', $pot );

		$blocks       = preg_split( '/\R{2,}/', trim( $pot ) ) ?: array();
		$nonEmpty     = 0;
		$excludedRefs = array();

		foreach ( $blocks as $index => $block ) {
			if ( 0 === $index ) {
				continue;
			}
			if ( preg_match( '/^msgid\s+"/m', $block ) ) {
				++$nonEmpty;
			}
			if ( preg_match_all( '/^#:\s+(.+)$/m', $block, $matches ) ) {
				foreach ( $matches[1] as $refLine ) {
					foreach ( preg_split( '/\s+/', trim( $refLine ) ) ?: array() as $ref ) {
						if ( preg_match( '/^(?:tests|vendor|node_modules|prototypes|lib)\//', $ref ) ) {
							$excludedRefs[] = $ref;
						}
					}
				}
			}
		}

		self::assertGreaterThanOrEqual( 350, $nonEmpty, 'Refreshed POT should cover full gettext surface (>=350 unique msgids).' );
		self::assertSame( array(), $excludedRefs, 'POT must not include strings from excluded or vendored directories.' );
	}

	public function testBusinessPhpGettextCallsUseCanonicalTextDomain(): void {
		$domainArgPos = array(
			'__'         => 1,
			'_e'         => 1,
			'esc_html__' => 1,
			'esc_html_e' => 1,
			'esc_attr__' => 1,
			'esc_attr_e' => 1,
			'_x'         => 2,
			'_ex'        => 2,
			'esc_html_x' => 2,
			'esc_attr_x' => 2,
			'_n'         => 3,
			'_nx'        => 4,
		);

		$files = array(
			$this->repoRoot . '/wp-chinese-converter.php',
			$this->repoRoot . '/uninstall.php',
		);
		$it    = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $this->repoRoot . '/includes', FilesystemIterator::SKIP_DOTS )
		);
		foreach ( $it as $fileInfo ) {
			if ( $fileInfo instanceof SplFileInfo && 'php' === $fileInfo->getExtension() ) {
				$files[] = $fileInfo->getPathname();
			}
		}

		$violations = array();
		foreach ( $files as $filePath ) {
			$rel = ltrim( str_replace( $this->repoRoot, '', $filePath ), '/' );
			if ( 'includes/core/ZhConversion.php' === $rel || 'includes/core/simple_html_dom.php' === $rel ) {
				continue;
			}
			$tokens = token_get_all( (string) file_get_contents( $filePath ) );
			$count  = count( $tokens );

			for ( $i = 0; $i < $count; ++$i ) {
				$tok = $tokens[ $i ];
				if ( ! is_array( $tok ) || T_STRING !== $tok[0] || ! isset( $domainArgPos[ $tok[1] ] ) ) {
					continue;
				}

				$prev = $i - 1;
				while ( $prev >= 0 && is_array( $tokens[ $prev ] ) && in_array( $tokens[ $prev ][0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
					--$prev;
				}
				if ( $prev >= 0 && is_array( $tokens[ $prev ] ) && in_array( $tokens[ $prev ][0], array( T_FUNCTION, T_OBJECT_OPERATOR, T_DOUBLE_COLON ), true ) ) {
					continue;
				}

				$next = $i + 1;
				while ( $next < $count && is_array( $tokens[ $next ] ) && in_array( $tokens[ $next ][0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
					++$next;
				}
				if ( $next >= $count || '(' !== $tokens[ $next ] ) {
					continue;
				}

				$args  = array( array() );
				$depth = 0;
				for ( $j = $next + 1; $j < $count; ++$j ) {
					$cur = $tokens[ $j ];
					if ( '(' === $cur || '[' === $cur || '{' === $cur ) {
						++$depth;
						$args[ count( $args ) - 1 ][] = $cur;
					} elseif ( ')' === $cur || ']' === $cur || '}' === $cur ) {
						if ( 0 === $depth && ')' === $cur ) {
							break;
						}
						--$depth;
						$args[ count( $args ) - 1 ][] = $cur;
					} elseif ( ',' === $cur && 0 === $depth ) {
						$args[] = array();
					} else {
						if ( ! is_array( $cur ) || ! in_array( $cur[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
							$args[ count( $args ) - 1 ][] = $cur;
						}
					}
				}

				$expectedIdx = $domainArgPos[ $tok[1] ];
				if ( ! isset( $args[ $expectedIdx ] ) || 1 !== count( $args[ $expectedIdx ] ) || ! is_array( $args[ $expectedIdx ][0] ) ) {
					$violations[] = sprintf( '%s:%d %s() missing literal domain argument', $rel, $tok[2], $tok[1] );
					continue;
				}
				$domLit = trim( $args[ $expectedIdx ][0][1], "'\"" );
				if ( 'wp-chinese-converter' !== $domLit ) {
					$violations[] = sprintf( '%s:%d %s() wrong domain "%s"', $rel, $tok[2], $tok[1], $domLit );
				}
			}
		}

		self::assertSame( array(), $violations );
	}
}
