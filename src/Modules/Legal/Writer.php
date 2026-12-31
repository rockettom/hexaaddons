<?php
namespace HexaAddOns\Modules\Legal;

defined( 'ABSPATH' ) || exit;

/** The texts of the documents, as blocks of the editor. What is missing is marked with <mark>. */
final class Writer {

	/** @param array<string,mixed> $set Settings of the module. */
	public static function make( string $doc, array $set ): string {
		$w = new self( $set );
		switch ( $doc ) {
			case 'cookies':
				return $w->cookies();
			case 'terms':
				return $w->terms();
			case 'returns':
				return $w->returns();
		}
		return $w->privacy();
	}

	/** @var array<string,mixed> */
	private array $set;
	/** @var string[] */
	private array $out = array();

	/** @param array<string,mixed> $set */
	private function __construct( array $set ) {
		$this->set = $set + array( 'country' => 'eu', 'returns' => 'buyer' );
		$this->p( '<mark>[' . esc_html__( 'A draft made by HexaAddOns. It is not legal advice. Fill in what is marked, have the text checked, then remove this note and publish the page.', 'hexaaddons' ) . ']</mark>' );
	}

	private function todo( string $what ): string {
		return '<mark>[' . esc_html( $what ) . ']</mark>';
	}

	/** Text of a setting, or a mark when it is empty. */
	private function val( string $key, string $what ): string {
		$v = trim( (string) ( $this->set[ $key ] ?? '' ) );
		return '' !== $v ? nl2br( esc_html( $v ) ) : $this->todo( $what );
	}

	private function on( string $key ): bool {
		return ! empty( $this->set[ $key ] );
	}

	/** @return string[] */
	private function lines( string $key ): array {
		return array_values( array_filter( array_map( 'trim', (array) preg_split( '/\R/', (string) ( $this->set[ $key ] ?? '' ) ) ), static fn( string $l ): bool => '' !== $l ) );
	}

	private function p( string $html ): void {
		$this->out[] = "<!-- wp:paragraph -->\n<p>$html</p>\n<!-- /wp:paragraph -->";
	}

	private function h( string $text ): void {
		$this->out[] = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $text ) . "</h2>\n<!-- /wp:heading -->";
	}

	/** @param string[] $items Items; already escaped. */
	private function ul( array $items ): void {
		$this->out[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', array_map( static fn( string $i ): string => "<!-- wp:list-item -->\n<li>" . $i . "</li>\n<!-- /wp:list-item -->", $items ) ) . "</ul>\n<!-- /wp:list -->";
	}

	private function done(): string {
		return implode( "\n\n", $this->out );
	}

	private function who(): string {
		$tax = trim( (string) ( $this->set['tax_id'] ?? '' ) );
		return '<strong>' . $this->val( 'company', __( 'name of the company', 'hexaaddons' ) ) . '</strong><br>' . $this->val( 'address', __( 'address', 'hexaaddons' ) )
			. ( '' !== $tax ? '<br>' . esc_html__( 'Tax number', 'hexaaddons' ) . ': ' . esc_html( $tax ) : '' )
			. '<br>' . esc_html__( 'E-mail', 'hexaaddons' ) . ': ' . $this->val( 'email', __( 'e-mail address', 'hexaaddons' ) )
			. ( '' !== trim( (string) ( $this->set['phone'] ?? '' ) ) ? '<br>' . esc_html__( 'Phone', 'hexaaddons' ) . ': ' . esc_html( (string) $this->set['phone'] ) : '' );
	}

	private function today(): string {
		/* translators: %s: date */
		return esc_html( sprintf( __( 'Date of this text: %s.', 'hexaaddons' ), wp_date( (string) get_option( 'date_format' ) ) ) );
	}

	// ---- Privacy policy ----

	private function privacy(): string {
		$this->p( esc_html__( 'This policy explains what we do with the personal data of the people who use this site, and what rights they have.', 'hexaaddons' ) );
		$this->h( __( 'Who is responsible for your data', 'hexaaddons' ) );
		$this->p( $this->who() );

		$this->h( __( 'What we do with data, why and on what basis', 'hexaaddons' ) );
		$rows = array();
		if ( $this->on( 'forms' ) ) {
			$rows[] = esc_html__( 'Contact forms: your name, e-mail address and message, to answer you. Basis: our legitimate interest in answering questions (Article 6(1)(f) of the GDPR), or steps before a contract that you ask for (Article 6(1)(b)).', 'hexaaddons' ) . ( '' !== trim( (string) ( $this->set['keep_forms'] ?? '' ) ) ? ' ' . esc_html( sprintf( /* translators: %s: period, e.g. 12 months */ __( 'We keep the messages for %s.', 'hexaaddons' ), (string) $this->set['keep_forms'] ) ) : ' ' . $this->todo( __( 'how long messages are kept', 'hexaaddons' ) ) );
		}
		if ( $this->on( 'comments' ) ) {
			$rows[] = esc_html__( 'Comments: the name, e-mail address and text you write, to show your comment and fight spam. Basis: your consent (Article 6(1)(a)) given by sending the comment.', 'hexaaddons' );
		}
		if ( $this->on( 'accounts' ) ) {
			$rows[] = esc_html__( 'Accounts: the data you give when you sign up and the history of your use of the account, to run the account. Basis: the contract about the account (Article 6(1)(b)).', 'hexaaddons' );
		}
		if ( $this->on( 'newsletter' ) ) {
			$rows[] = esc_html__( 'Newsletter: your e-mail address, to send you the newsletter until you sign out. Basis: your consent (Article 6(1)(a)). You can sign out in every message.', 'hexaaddons' );
		}
		if ( $this->on( 'shop' ) ) {
			$rows[] = esc_html__( 'Orders: your name, address, e-mail, phone and the data of the order, to carry out the order and deliver it. Basis: the contract (Article 6(1)(b)). We keep the documents of the sale as long as the law about accounting and taxes requires (Article 6(1)(c)) and for the time in which claims can be made (Article 6(1)(f)).', 'hexaaddons' );
		}
		if ( $this->on( 'stats' ) ) {
			$rows[] = esc_html__( 'Statistics: data about how the site is used, to improve it. Basis: your consent (Article 6(1)(a)), given in the cookie banner.', 'hexaaddons' );
		}
		if ( $this->on( 'ads' ) ) {
			$rows[] = esc_html__( 'Advertising: data about your visit, to show our ads and to measure them. Basis: your consent (Article 6(1)(a)), given in the cookie banner.', 'hexaaddons' );
		}
		$rows[] = esc_html__( 'Technical data of the visit (the internet address, the time and the browser), to keep the site safe and working. Basis: our legitimate interest (Article 6(1)(f)).', 'hexaaddons' );
		$this->ul( $rows );

		$this->h( __( 'Who gets the data', 'hexaaddons' ) );
		$services = array_map( 'esc_html', $this->lines( 'services' ) );
		$this->p( esc_html__( 'We use companies that work for us and process data on our orders, for example for hosting, e-mail, payments or delivery. We give data to others only when the law requires it.', 'hexaaddons' ) );
		$this->ul( $services ? $services : array( $this->todo( __( 'list of the companies that receive data and what they do', 'hexaaddons' ) ) ) );
		$this->p( esc_html__( 'If a company processes data outside the European Economic Area, it happens on the basis of a decision of the European Commission or of standard contractual clauses.', 'hexaaddons' ) . ' ' . $this->todo( __( 'check which of your services do it', 'hexaaddons' ) ) );

		$this->h( __( 'Your rights', 'hexaaddons' ) );
		$this->ul(
			array(
				esc_html__( 'to see your data and get a copy of it,', 'hexaaddons' ),
				esc_html__( 'to have wrong data corrected and to have data deleted,', 'hexaaddons' ),
				esc_html__( 'to limit the use of your data and to object to it,', 'hexaaddons' ),
				esc_html__( 'to move your data to another company,', 'hexaaddons' ),
				esc_html__( 'to take back a consent at any time; this does not change what was done before,', 'hexaaddons' ),
				esc_html__( 'to complain to the authority that supervises data protection.', 'hexaaddons' ),
			)
		);
		$this->p( esc_html__( 'To use these rights write to us at the address above.', 'hexaaddons' ) );
		$this->p( 'pl' === ( $this->set['country'] ?? '' ) ? esc_html__( 'In Poland the authority is the President of the Personal Data Protection Office (Prezes Urzędu Ochrony Danych Osobowych), ul. Stawki 2, 00-193 Warsaw.', 'hexaaddons' ) : $this->todo( __( 'name and address of your data protection authority', 'hexaaddons' ) ) );
		$this->p( esc_html__( 'We do not make decisions about you only by automated means.', 'hexaaddons' ) . ' ' . $this->today() );
		return $this->done();
	}

	// ---- Cookie policy ----

	private function cookies(): string {
		$this->p( esc_html__( 'Cookies are small files that a site saves in your browser. This page says which ones we use and how you can change your choice.', 'hexaaddons' ) );
		$this->h( __( 'Kinds of cookies', 'hexaaddons' ) );
		$kinds = array(
			esc_html__( 'Necessary: they make the site work, for example keep you logged in or remember what is in the cart. They do not need your consent.', 'hexaaddons' ),
			esc_html__( 'Preferences: they remember your choices, for example the language.', 'hexaaddons' ),
		);
		if ( $this->on( 'stats' ) ) {
			$kinds[] = esc_html__( 'Statistics: they show us how the site is used. We use them only with your consent.', 'hexaaddons' );
		}
		if ( $this->on( 'ads' ) ) {
			$kinds[] = esc_html__( 'Marketing: they are used to show ads and to measure them. We use them only with your consent.', 'hexaaddons' );
		}
		$this->ul( $kinds );
		$this->h( __( 'How to change your choice', 'hexaaddons' ) );
		$this->p( esc_html__( 'You can open the settings of cookies again at any time with the button on the site or with this link:', 'hexaaddons' ) . ' <a href="#hexa-cookies">' . esc_html__( 'Change the settings of cookies', 'hexaaddons' ) . '</a>. ' . esc_html__( 'You can also delete cookies or block them in your browser.', 'hexaaddons' ) );
		$this->h( __( 'Cookies on this site', 'hexaaddons' ) );
		$list = array();
		if ( function_exists( 'WC' ) ) {
			$list[] = esc_html__( 'woocommerce_cart_hash, woocommerce_items_in_cart, wp_woocommerce_session_*: the cart and the session of the shop. Necessary. They last until the end of the session or two days.', 'hexaaddons' );
		}
		$list[] = esc_html__( 'wordpress_logged_in_*, wordpress_sec_*, wp-settings-*: logging in. Necessary. They last until the end of the session or a few weeks.', 'hexaaddons' );
		$list[] = $this->todo( __( 'the other cookies of your site: name, who sets it, what it is for, how long it lasts', 'hexaaddons' ) );
		$this->ul( $list );
		$this->p( $this->who() . ' ' . $this->today() );
		return $this->done();
	}

	// ---- Terms of a shop ----

	private function terms(): string {
		$this->h( __( '1. The seller', 'hexaaddons' ) );
		$this->p( $this->who() );
		$this->h( __( '2. Orders', 'hexaaddons' ) );
		$this->p( esc_html__( 'Prices in the shop are given with taxes. An order is made by choosing goods, giving the data needed for the delivery and the payment and confirming the order. The contract is made when we confirm that we accept the order.', 'hexaaddons' ) );
		$this->h( __( '3. Payment', 'hexaaddons' ) );
		$pay = array_map( 'esc_html', $this->lines( 'pay' ) );
		$this->ul( $pay ? $pay : array( $this->todo( __( 'ways to pay', 'hexaaddons' ) ) ) );
		$this->h( __( '4. Delivery', 'hexaaddons' ) );
		$del = array_map( 'esc_html', $this->lines( 'delivery' ) );
		$this->ul( $del ? $del : array( $this->todo( __( 'ways of delivery, their price and time', 'hexaaddons' ) ) ) );
		$this->p( esc_html__( 'Please check the parcel when you receive it. If it is damaged, tell the courier and us at once.', 'hexaaddons' ) );
		$this->h( __( '5. Withdrawal from the contract', 'hexaaddons' ) );
		$this->p( esc_html__( 'A consumer can withdraw from the contract within 14 days without giving a reason. The details are in the information about returns.', 'hexaaddons' ) . ' ' . $this->todo( __( 'link to the page with the information about returns', 'hexaaddons' ) ) );
		$this->h( __( '6. Complaints', 'hexaaddons' ) );
		if ( 'pl' === ( $this->set['country'] ?? '' ) ) {
			$this->p( esc_html__( 'The seller is responsible for a lack of conformity of the goods with the contract on the terms of the Polish Consumer Rights Act and the Civil Code. The seller answers for it for two years from the delivery of the goods. A complaint can be sent to the e-mail address or the postal address given above. We answer within 14 days.', 'hexaaddons' ) );
		} else {
			$this->p( esc_html__( 'The seller is responsible for a lack of conformity of the goods with the contract on the terms of the law of the consumer\'s country, at least for two years from the delivery of the goods. A complaint can be sent to the e-mail address or the postal address given above. We answer without delay.', 'hexaaddons' ) . ' ' . $this->todo( __( 'check the time in which you answer', 'hexaaddons' ) ) );
		}
		$this->h( __( '7. Personal data', 'hexaaddons' ) );
		$this->p( esc_html__( 'We process personal data as described in the privacy policy.', 'hexaaddons' ) . ' ' . $this->todo( __( 'link to the privacy policy', 'hexaaddons' ) ) );
		$this->h( __( '8. Final provisions', 'hexaaddons' ) );
		$this->p( esc_html__( 'A consumer may use out-of-court ways of solving disputes, for example mediation or a procedure before a consumer organisation or an authority for the protection of consumers. We may change these terms; the change does not apply to orders made before it.', 'hexaaddons' ) . ' ' . $this->today() );
		return $this->done();
	}

	// ---- Returns ----

	private function returns(): string {
		$this->h( __( 'Right to withdraw from the contract', 'hexaaddons' ) );
		$this->p( esc_html__( 'You have the right to withdraw from this contract within 14 days without giving any reason. The period ends 14 days after the day on which you, or a person you name who is not the carrier, took the goods. If you ordered several goods in one order that are delivered separately, it ends 14 days after the last of them.', 'hexaaddons' ) );
		$this->h( __( 'How to withdraw', 'hexaaddons' ) );
		$this->p( esc_html__( 'To use the right, tell us your decision in a clear statement, for example by post or e-mail. You can use the form on our site, but you do not have to.', 'hexaaddons' ) );
		$this->p( $this->who() );
		$this->p( $this->todo( __( 'link to the form of withdrawal, if you have one', 'hexaaddons' ) ) );
		$this->p( esc_html__( 'It is enough to send your statement before the period ends.', 'hexaaddons' ) );
		$this->h( __( 'What happens next', 'hexaaddons' ) );
		$this->p( esc_html__( 'We return all payments we received from you, including the cost of the cheapest usual delivery, within 14 days after we learn of your decision. We may wait with the refund until we get the goods back or you show that you sent them. We refund by the same means you paid with, unless you agree to another.', 'hexaaddons' ) );
		$this->p( esc_html__( 'Send the goods back to us without delay, and in any case within 14 days after you told us about the withdrawal.', 'hexaaddons' ) . ' ' . ( 'seller' === ( $this->set['returns'] ?? '' ) ? esc_html__( 'We pay the cost of returning the goods.', 'hexaaddons' ) : esc_html__( 'You pay the direct cost of returning the goods.', 'hexaaddons' ) ) . ' ' . esc_html__( 'You are responsible only for a fall in the value of the goods that comes from handling them in a way that is not needed to find out their nature, characteristics and how they work.', 'hexaaddons' ) );
		$this->h( __( 'When the right does not apply', 'hexaaddons' ) );
		$this->ul(
			array(
				esc_html__( 'goods made to your order or clearly personalised,', 'hexaaddons' ),
				esc_html__( 'goods that spoil quickly or have a short date of use,', 'hexaaddons' ),
				esc_html__( 'sealed goods that cannot be returned for reasons of health or hygiene, when the seal was broken after delivery,', 'hexaaddons' ),
				esc_html__( 'digital content that is not on a physical carrier, when it began with your consent and you were told that you lose the right.', 'hexaaddons' ),
			)
		);
		$this->p( $this->today() );
		return $this->done();
	}
}
