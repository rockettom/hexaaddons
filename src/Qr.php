<?php
namespace HexaAddOns;

defined( 'ABSPATH' ) || exit;

/**
 * QR codes made on this site (ISO/IEC 18004, bytes, error correction M, versions 1-20), so a secret never goes to an
 * outside service.
 */
final class Qr {

	/** Error correction M: bytes of correction in a block and number of blocks, by version. */
	private const CORRECTION = array( 1 => 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26 );
	private const BLOCKS     = array( 1 => 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16 );

	/** @var array<int,array<int,int>> 1 = dark. */
	private array $m = array();

	/** @var array<int,array<int,bool>> Modules that are not data. */
	private array $fixed = array();

	private int $size;

	private function __construct( private int $version ) {
		$this->size = 17 + 4 * $version;
		$this->m    = array_fill( 0, $this->size, array_fill( 0, $this->size, 0 ) );
	}

	/** @return array<int,array<int,int>> Rows of 0 and 1; empty when the text is too long. */
	public static function matrix( string $text ): array {
		$n = strlen( $text );
		for ( $v = 1; $v <= 20; $v++ ) {
			$room = intdiv( self::modules( $v ), 8 ) - self::CORRECTION[ $v ] * self::BLOCKS[ $v ];
			if ( 4 + ( $v < 10 ? 8 : 16 ) + 8 * $n <= 8 * $room ) {
				$q = new self( $v );
				$q->patterns();
				$q->data( $q->codewords( $text, $room ) );
				$q->mask();
				return $q->m;
			}
		}
		return array();
	}

	/** @param int $size Width in pixels. */
	public static function svg( string $text, int $size, string $label ): string {
		$m = self::matrix( $text );
		if ( ! $m ) {
			return '';
		}
		$path = '';
		foreach ( $m as $y => $row ) {
			foreach ( $row as $x => $dark ) {
				$path .= $dark ? 'M' . ( $x + 4 ) . ' ' . ( $y + 4 ) . 'h1v1h-1z' : '';
			}
		}
		$all = count( $m ) + 8;
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $all . ' ' . $all . '" width="' . $size . '" height="' . $size . '" role="img" aria-label="' . esc_attr( $label ) . '" shape-rendering="crispEdges"><path fill="#fff" d="M0 0h' . $all . 'v' . $all . 'H0z"/><path fill="#000" d="' . $path . '"/></svg>';
	}

	/** Number of modules that hold data and correction. */
	private static function modules( int $v ): int {
		$n = ( 16 * $v + 128 ) * $v + 64;
		if ( $v >= 2 ) {
			$k  = intdiv( $v, 7 ) + 2;
			$n -= ( 25 * $k - 10 ) * $k - 55;
			$n -= $v >= 7 ? 36 : 0;
		}
		return $n;
	}

	/** @return int[] */
	private function codewords( string $text, int $room ): array {
		$bits = '0100' . str_pad( decbin( strlen( $text ) ), $this->version < 10 ? 8 : 16, '0', STR_PAD_LEFT );
		foreach ( str_split( $text ) as $c ) {
			$bits .= str_pad( decbin( ord( $c ) ), 8, '0', STR_PAD_LEFT );
		}
		$bits .= str_repeat( '0', min( 4, $room * 8 - strlen( $bits ) ) );
		$bits .= str_repeat( '0', ( 8 - strlen( $bits ) % 8 ) % 8 );
		$data  = array_map( static fn( string $b ): int => (int) bindec( $b ), str_split( $bits, 8 ) );
		for ( $pad = 0xEC; count( $data ) < $room; $pad ^= 0xEC ^ 0x11 ) {
			$data[] = $pad;
		}

		// Blocks: the last ones are one byte longer.
		$total  = intdiv( self::modules( $this->version ), 8 );
		$blocks = self::BLOCKS[ $this->version ];
		$ecc    = self::CORRECTION[ $this->version ];
		$short  = $blocks - $total % $blocks;
		$len    = intdiv( $total, $blocks ) - $ecc;
		$by     = self::divisor( $ecc );
		$parts  = array();
		$fix    = array();
		for ( $i = 0, $at = 0; $i < $blocks; $i++ ) {
			$n       = $len + ( $i < $short ? 0 : 1 );
			$parts[] = array_slice( $data, $at, $n );
			$fix[]   = self::remainder( $parts[ $i ], $by );
			$at     += $n;
		}
		$out = array();
		for ( $i = 0; $i <= $len; $i++ ) {
			foreach ( $parts as $p ) {
				if ( isset( $p[ $i ] ) ) {
					$out[] = $p[ $i ];
				}
			}
		}
		for ( $i = 0; $i < $ecc; $i++ ) {
			foreach ( $fix as $p ) {
				$out[] = $p[ $i ];
			}
		}
		return $out;
	}

	/** Multiplication in GF(2^8 / 0x11D). */
	private static function times( int $a, int $b ): int {
		$z = 0;
		for ( $i = 7; $i >= 0; $i-- ) {
			$z  = ( $z << 1 ) ^ ( ( $z >> 7 ) * 0x11D );
			$z ^= ( ( $b >> $i ) & 1 ) * $a;
		}
		return $z;
	}

	/** @return int[] */
	private static function divisor( int $degree ): array {
		$out  = array_fill( 0, $degree - 1, 0 );
		$out[] = 1;
		$root = 1;
		for ( $i = 0; $i < $degree; $i++ ) {
			for ( $j = 0; $j < $degree; $j++ ) {
				$out[ $j ] = self::times( $out[ $j ], $root ) ^ ( $out[ $j + 1 ] ?? 0 );
			}
			$root = self::times( $root, 2 );
		}
		return $out;
	}

	/** @param int[] $data @param int[] $by @return int[] */
	private static function remainder( array $data, array $by ): array {
		$out = array_fill( 0, count( $by ), 0 );
		foreach ( $data as $b ) {
			$f     = $b ^ (int) array_shift( $out );
			$out[] = 0;
			foreach ( $by as $i => $c ) {
				$out[ $i ] ^= self::times( $c, $f );
			}
		}
		return $out;
	}

	private function set( int $x, int $y, bool $dark ): void {
		$this->m[ $y ][ $x ]     = $dark ? 1 : 0;
		$this->fixed[ $y ][ $x ] = true;
	}

	private function patterns(): void {
		$n = $this->size;
		for ( $i = 0; $i < $n; $i++ ) {
			$this->set( 6, $i, 0 === $i % 2 );
			$this->set( $i, 6, 0 === $i % 2 );
		}
		foreach ( array( array( 3, 3 ), array( $n - 4, 3 ), array( 3, $n - 4 ) ) as $c ) {
			for ( $dy = -4; $dy <= 4; $dy++ ) {
				for ( $dx = -4; $dx <= 4; $dx++ ) {
					$x = $c[0] + $dx;
					$y = $c[1] + $dy;
					if ( $x >= 0 && $x < $n && $y >= 0 && $y < $n ) {
						$this->set( $x, $y, ! in_array( max( abs( $dx ), abs( $dy ) ), array( 2, 4 ), true ) );
					}
				}
			}
		}
		$at = $this->places();
		$k  = count( $at );
		foreach ( $at as $i => $x ) {
			foreach ( $at as $j => $y ) {
				if ( ( 0 === $i && 0 === $j ) || ( 0 === $i && $k - 1 === $j ) || ( $k - 1 === $i && 0 === $j ) ) {
					continue;
				}
				for ( $dy = -2; $dy <= 2; $dy++ ) {
					for ( $dx = -2; $dx <= 2; $dx++ ) {
						$this->set( $x + $dx, $y + $dy, 1 !== max( abs( $dx ), abs( $dy ) ) );
					}
				}
			}
		}
		$this->format( 0 );
		if ( $this->version >= 7 ) {
			$rest = $this->version;
			for ( $i = 0; $i < 12; $i++ ) {
				$rest = ( $rest << 1 ) ^ ( ( $rest >> 11 ) * 0x1F25 );
			}
			$bits = $this->version << 12 | $rest;
			for ( $i = 0; $i < 18; $i++ ) {
				$a = $n - 11 + $i % 3;
				$b = intdiv( $i, 3 );
				$this->set( $a, $b, 1 === ( ( $bits >> $i ) & 1 ) );
				$this->set( $b, $a, 1 === ( ( $bits >> $i ) & 1 ) );
			}
		}
	}

	/** @return int[] Centres of the small squares. */
	private function places(): array {
		if ( 1 === $this->version ) {
			return array();
		}
		$k    = intdiv( $this->version, 7 ) + 2;
		$step = intdiv( $this->version * 8 + $k * 3 + 5, $k * 4 - 4 ) * 2;
		$out  = array();
		for ( $i = 0, $p = $this->size - 7; $i < $k - 1; $i++, $p -= $step ) {
			array_unshift( $out, $p );
		}
		array_unshift( $out, 6 );
		return $out;
	}

	/** Which mask was used; level M is 0. */
	private function format( int $mask ): void {
		$rest = $mask;
		for ( $i = 0; $i < 10; $i++ ) {
			$rest = ( $rest << 1 ) ^ ( ( $rest >> 9 ) * 0x537 );
		}
		$bits = ( $mask << 10 | $rest ) ^ 0x5412;
		$bit  = static fn( int $i ): bool => 1 === ( ( $bits >> $i ) & 1 );
		$n    = $this->size;
		for ( $i = 0; $i <= 5; $i++ ) {
			$this->set( 8, $i, $bit( $i ) );
		}
		$this->set( 8, 7, $bit( 6 ) );
		$this->set( 8, 8, $bit( 7 ) );
		$this->set( 7, 8, $bit( 8 ) );
		for ( $i = 9; $i < 15; $i++ ) {
			$this->set( 14 - $i, 8, $bit( $i ) );
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$this->set( $n - 1 - $i, 8, $bit( $i ) );
		}
		for ( $i = 8; $i < 15; $i++ ) {
			$this->set( 8, $n - 15 + $i, $bit( $i ) );
		}
		$this->set( 8, $n - 8, true );
	}

	/** @param int[] $bytes */
	private function data( array $bytes ): void {
		$n   = $this->size;
		$i   = 0;
		$all = count( $bytes ) * 8;
		for ( $right = $n - 1; $right >= 1; $right -= 2 ) {
			$right = 6 === $right ? 5 : $right;
			for ( $v = 0; $v < $n; $v++ ) {
				for ( $j = 0; $j < 2; $j++ ) {
					$x = $right - $j;
					$y = 0 === ( ( $right + 1 ) & 2 ) ? $n - 1 - $v : $v;
					if ( ! isset( $this->fixed[ $y ][ $x ] ) && $i < $all ) {
						$this->m[ $y ][ $x ] = ( $bytes[ $i >> 3 ] >> ( 7 - ( $i & 7 ) ) ) & 1;
						++$i;
					}
				}
			}
		}
	}

	private function mask(): void {
		$plain = $this->m;
		$best  = array( PHP_INT_MAX, array() );
		for ( $k = 0; $k < 8; $k++ ) {
			$this->m = $plain;
			foreach ( $this->m as $y => $row ) {
				foreach ( $row as $x => $bit ) {
					$turn = 0 === match ( $k ) {
						0 => ( $x + $y ) % 2,
						1 => $y % 2,
						2 => $x % 3,
						3 => ( $x + $y ) % 3,
						4 => ( intdiv( $x, 3 ) + intdiv( $y, 2 ) ) % 2,
						5 => $x * $y % 2 + $x * $y % 3,
						6 => ( $x * $y % 2 + $x * $y % 3 ) % 2,
						7 => ( ( $x + $y ) % 2 + $x * $y % 3 ) % 2,
					};
					if ( $turn && ! isset( $this->fixed[ $y ][ $x ] ) ) {
						$this->m[ $y ][ $x ] = 1 - $bit;
					}
				}
			}
			$this->format( $k );
			$bad = $this->penalty();
			if ( $bad < $best[0] ) {
				$best = array( $bad, $this->m );
			}
		}
		$this->m = $best[1];
	}

	/** How hard the picture is to read. */
	private function penalty(): int {
		$n     = $this->size;
		$bad   = 0;
		$dark  = 0;
		$lines = array();
		foreach ( $this->m as $y => $row ) {
			$lines[] = implode( '', $row );
			$lines[] = implode( '', array_column( $this->m, $y ) );
			$dark   += array_sum( $row );
		}
		foreach ( $lines as $line ) {
			preg_match_all( '/0{5,}|1{5,}/', $line, $runs );
			foreach ( $runs[0] as $run ) {
				$bad += strlen( $run ) - 2;
			}
			$bad += 40 * ( preg_match_all( '/(?=10111010000)/', $line ) + preg_match_all( '/(?=00001011101)/', $line ) );
		}
		for ( $y = 1; $y < $n; $y++ ) {
			for ( $x = 1; $x < $n; $x++ ) {
				$sum  = $this->m[ $y ][ $x ] + $this->m[ $y - 1 ][ $x ] + $this->m[ $y ][ $x - 1 ] + $this->m[ $y - 1 ][ $x - 1 ];
				$bad += 0 === $sum || 4 === $sum ? 3 : 0;
			}
		}
		return $bad + 10 * (int) floor( abs( $dark * 20 - $n * $n * 10 ) / ( $n * $n ) );
	}
}
