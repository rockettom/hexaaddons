<?php
namespace HexaAddOns\Modules\Svg;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps only drawing elements and attributes known to be safe: no scripts, events, HTML, animation of links,
 * or anything loaded from another address. What is not on the lists is dropped.
 */
final class Cleaner {

	private const NS    = 'http://www.w3.org/2000/svg';
	private const XLINK = 'http://www.w3.org/1999/xlink';

	private const TAGS = array(
		'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan', 'textPath', 'image', 'style', 'switch',
		'linearGradient', 'radialGradient', 'stop', 'pattern', 'clipPath', 'mask', 'marker', 'filter', 'view',
		'feBlend', 'feColorMatrix', 'feComponentTransfer', 'feComposite', 'feConvolveMatrix', 'feDiffuseLighting', 'feDisplacementMap', 'feDistantLight', 'feDropShadow', 'feFlood', 'feFuncA', 'feFuncB', 'feFuncG', 'feFuncR',
		'feGaussianBlur', 'feMerge', 'feMergeNode', 'feMorphology', 'feOffset', 'fePointLight', 'feSpecularLighting', 'feSpotLight', 'feTile', 'feTurbulence',
	);

	private const ATTRS = array(
		'id', 'class', 'style', 'lang', 'role', 'version', 'width', 'height', 'viewBox', 'preserveAspectRatio', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'fr', 'd', 'points', 'pathLength',
		'transform', 'transform-origin', 'transform-box', 'dx', 'dy', 'rotate', 'textLength', 'lengthAdjust', 'startOffset', 'method', 'spacing', 'side',
		'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-opacity', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'paint-order', 'vector-effect',
		'opacity', 'color', 'display', 'visibility', 'overflow', 'clip', 'clip-path', 'clip-rule', 'mask', 'mask-type', 'filter', 'mix-blend-mode', 'isolation', 'enable-background', 'color-interpolation', 'color-interpolation-filters', 'color-rendering',
		'shape-rendering', 'text-rendering', 'image-rendering', 'marker-start', 'marker-mid', 'marker-end', 'markerWidth', 'markerHeight', 'markerUnits', 'refX', 'refY', 'orient',
		'font-family', 'font-size', 'font-size-adjust', 'font-stretch', 'font-style', 'font-variant', 'font-weight', 'letter-spacing', 'word-spacing', 'text-anchor', 'text-decoration', 'dominant-baseline', 'alignment-baseline', 'baseline-shift', 'direction', 'unicode-bidi', 'writing-mode', 'white-space',
		'offset', 'stop-color', 'stop-opacity', 'gradientUnits', 'gradientTransform', 'spreadMethod', 'patternUnits', 'patternContentUnits', 'patternTransform', 'clipPathUnits', 'maskUnits', 'maskContentUnits', 'filterUnits', 'primitiveUnits',
		'in', 'in2', 'result', 'mode', 'type', 'values', 'operator', 'k1', 'k2', 'k3', 'k4', 'stdDeviation', 'edgeMode', 'flood-color', 'flood-opacity', 'lighting-color', 'tableValues', 'slope', 'intercept', 'amplitude', 'exponent',
		'order', 'kernelMatrix', 'divisor', 'bias', 'targetX', 'targetY', 'preserveAlpha', 'surfaceScale', 'diffuseConstant', 'specularConstant', 'specularExponent', 'scale', 'xChannelSelector', 'yChannelSelector', 'azimuth', 'elevation',
		'radius', 'baseFrequency', 'numOctaves', 'seed', 'stitchTiles', 'z', 'pointsAtX', 'pointsAtY', 'pointsAtZ', 'limitingConeAngle',
		'aria-hidden', 'aria-label', 'aria-labelledby', 'aria-describedby', 'focusable',
	);

	private static function load( string $svg ): ?\DOMDocument {
		if ( ! class_exists( \DOMDocument::class ) || str_starts_with( $svg, "\x1f\x8b" ) ) {
			return null;
		}
		// UTF-8 only: another encoding could hide text from the checks below.
		$svg = (string) preg_replace( '/^\xEF\xBB\xBF/', '', $svg );
		if ( ! preg_match( '//u', $svg ) || str_contains( $svg, "\0" ) || ( preg_match( '/^\s*<\?xml[^>]*\bencoding\s*=\s*["\']([^"\']+)/i', $svg, $m ) && ! in_array( strtolower( $m[1] ), array( 'utf-8', 'us-ascii', 'ascii' ), true ) ) ) {
			return null;
		}
		// Graphics programs add a DOCTYPE; its entities could load files or grow without end.
		if ( stripos( $svg, '<!ENTITY' ) !== false ) {
			return null;
		}
		$svg  = (string) preg_replace( '/<!DOCTYPE[^>\[]*(\[[^\]]*\])?\s*>/i', '', $svg );
		$doc  = new \DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$ok   = $doc->loadXML( $svg, LIBXML_NONET | LIBXML_NOCDATA );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$root = $ok ? $doc->documentElement : null; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHP's DOM.
		return $root instanceof \DOMElement && 'svg' === $root->localName && self::NS === $root->namespaceURI && null === $doc->doctype ? $doc : null; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHP's DOM.
	}

	/** @return string|null The cleaned file, or null when it is not a readable SVG. */
	public static function clean( string $svg ): ?string {
		$doc = self::load( $svg );
		if ( ! $doc ) {
			return null;
		}
		$root = $doc->documentElement; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHP's DOM.
		self::walk( $root );
		$out = (string) $doc->saveXML( $root );
		return '' !== $out ? $out . "\n" : null;
	}

	// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHP's DOM.
	private static function walk( \DOMElement $el ): void {
		foreach ( iterator_to_array( $el->attributes ) as $attr ) {
			if ( ! self::attribute( $el, $attr ) ) {
				$el->removeAttributeNode( $attr );
			}
		}
		foreach ( iterator_to_array( $el->childNodes ) as $child ) {
			if ( $child instanceof \DOMElement ) {
				if ( self::NS === $child->namespaceURI && in_array( $child->localName, self::TAGS, true ) && ( 'style' !== $child->localName || self::css( $child->textContent ) ) ) {
					self::walk( $child );
				} else {
					$el->removeChild( $child );
				}
			} elseif ( ! $child instanceof \DOMText ) {
				$el->removeChild( $child ); // Comments, instructions, entities.
			}
		}
	}

	private static function attribute( \DOMElement $el, \DOMAttr $attr ): bool {
		$name  = $attr->localName;
		$value = $attr->value;
		if ( 'href' === $name && in_array( (string) $attr->namespaceURI, array( '', self::XLINK ), true ) ) {
			$value = trim( $value );
			// Parts of the same file, and pictures kept inside it. A picture of the type SVG is not cleaned, so it is refused.
			return 1 === preg_match( '/^#[^\s"\'<>()]+$/u', $value ) || ( 'image' === $el->localName && 1 === preg_match( '~^data:image/(png|jpe?g|gif|webp|avif);base64,[A-Za-z0-9+/=\s]+$~', $value ) );
		}
		if ( 'http://www.w3.org/XML/1998/namespace' === $attr->namespaceURI ) {
			return in_array( $name, array( 'space', 'lang' ), true );
		}
		if ( (string) $attr->namespaceURI !== '' || ! in_array( $name, self::ATTRS, true ) ) {
			return false;
		}
		return self::css( $value );
	}
	// phpcs:enable

	/** CSS and attributes that may hold url(): only parts of the same file, nothing loaded and nothing run. */
	private static function css( string $css ): bool {
		// Escapes and comments could hide the words looked for here.
		if ( str_contains( $css, '\\' ) || preg_match( '~/\*.*?(\*/|$)~s', $css ) && preg_match( '~@import|url|expression|javascript|image-set|src~i', (string) preg_replace( '~/\*.*?(\*/|$)~s', '', $css ) ) ) {
			return false;
		}
		if ( preg_match( '~@import|@font-face|@namespace|@charset|expression\s*\(|javascript\s*:|behavior\s*:|-moz-binding|image-set\s*\(|image\s*\(|\bsrc\s*\(|https?:|<~i', $css ) ) {
			return false;
		}
		preg_match_all( '~url\s*\(\s*(.)(.)?~is', $css, $m, PREG_SET_ORDER );
		foreach ( $m as $one ) {
			if ( '#' !== $one[1] && ! ( in_array( $one[1], array( '"', "'" ), true ) && '#' === ( $one[2] ?? '' ) ) ) {
				return false;
			}
		}
		return true;
	}

	/** @return array{0:int,1:int}|null Width and height in pixels. */
	public static function size( string $svg ): ?array {
		$doc = self::load( $svg );
		if ( ! $doc ) {
			return null;
		}
		$root = $doc->documentElement; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHP's DOM.
		$px   = static function ( string $v ): float {
			$unit = array( '' => 1, 'px' => 1, 'pt' => 4 / 3, 'pc' => 16, 'mm' => 96 / 25.4, 'cm' => 96 / 2.54, 'in' => 96 );
			return preg_match( '/^\s*([\d.]+)\s*(px|pt|pc|mm|cm|in)?\s*$/i', $v, $m ) ? (float) $m[1] * $unit[ strtolower( $m[2] ?? '' ) ] : 0.0;
		};
		$w    = $px( $root->getAttribute( 'width' ) );
		$h    = $px( $root->getAttribute( 'height' ) );
		$box  = preg_split( '/[\s,]+/', trim( $root->getAttribute( 'viewBox' ) ) ) ?: array();
		$bw   = 4 === count( $box ) ? (float) $box[2] : 0.0;
		$bh   = 4 === count( $box ) ? (float) $box[3] : 0.0;
		if ( $bw > 0 && $bh > 0 ) {
			if ( $w <= 0 && $h <= 0 ) {
				list( $w, $h ) = array( $bw, $bh );
			} elseif ( $w <= 0 ) {
				$w = $h * $bw / $bh;
			} elseif ( $h <= 0 ) {
				$h = $w * $bh / $bw;
			}
		}
		if ( $w <= 0 || $h <= 0 ) {
			return null;
		}
		// Icons are often 24 px wide: the size in the file says little about the wanted size, the proportions matter.
		return array( max( 1, (int) round( $w ) ), max( 1, (int) round( $h ) ) );
	}
}
