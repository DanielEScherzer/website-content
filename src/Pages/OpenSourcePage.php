<?php
declare( strict_types = 1 );

namespace DanielWebsite\Pages;

use DanielEScherzer\HTMLBuilder\FluentHTML;
use DanielWebsite\SitemapEntry;

#[SitemapEntry( 'OpenSource' )]
class OpenSourcePage extends BasePage {

	private const OPEN_SOURCE_PRESENTATIONS = [
		'PHP-8.5' => [
			'title' => 'PHP 8.5: New Features from the Source',
			'iterations' => [
				[
					'conf' => 'Longhorn PHP Conference',
					'loc' => 'Austin, Texas',
					'date' => 'October 2025',
					'slides' => '20251025 Longhorn PHP presentation.pdf',
					'blog' => '20251029-longhorn-php#content-my-talk',
				],
				[
					'conf' => 'MergePHP',
					'loc' => 'Remote',
					'date' => 'November 2025',
					'slides' => '20251117 MergePHP presentation.pdf',
					'blog' => '20251118-mergephp-talk',
				],
				[
					'conf' => 'ConFoo Montreal 2026',
					'loc' => 'Montreal, Canada',
					'date' => 'February 2026',
					'slides' => '20260226 ConFoo PHP presentation.pdf',
					'blog' => '20260302-confoo#content-php-85',
				],
			],
		],
		'Intro-Rust-Experience-Devs' => [
			'title' => 'Introduction to Rust for Experienced Software Developers',
			'iterations' => [
				[
					'conf' => 'ConFoo Montreal 2026',
					'loc' => 'Montreal, Canada',
					'date' => 'February 2026',
					'slides' => '20260225 ConFoo Rust presentation.pdf',
					'blog' => '20260302-confoo#content-intro-to-rust',
				],
			],
		],
		'PHP-8.6' => [
			'title' => 'PHP 8.6: The Inside Scoop',
			'iterations' => [
				[
					'conf' => 'PHP Tek 2026',
					'loc' => 'Chicago, Illinois',
					'date' => 'May 2026',
					'slides' => '20260520 PHPTek PHP 8.6 presentation.pdf',
					'blog' => '20260525-phptek-2026',
				],
				[
					'conf' => 'Longhorn PHP Conference',
					'loc' => 'Austin, Texas',
					'date' => 'October 2026',
					'slides' => '20261016 Longhorn PHP presentation.pdf',
					'blog' => '20261019-longhorn-php',
				],
				[
					'conf' => 'MergePHP',
					'loc' => 'Remote',
					'date' => 'November 2026',
					'slides' => '20261112 MergePHP presentation.pdf',
					'blog' => '20261113-mergephp-talk',
				],
				[
					'conf' => 'ConFoo Montreal 2027',
					'loc' => 'Montreal, Canada',
					'date' => 'February 2027',
					'upcoming' => true,
				],
			],
		],
		'PHP-SemVer' => [
			'title' => 'Semantic Versioning and the PHP Ecosystem: A Reality Check',
			'iterations' => [
				[
					'conf' => 'PHP Tek 2026',
					'loc' => 'Chicago, Illinois',
					'date' => 'May 2026',
					'slides' => '20260521 PHPTek SemVer presentation.pdf',
					'blog' => '20260525-phptek-2026',
				],
			],
		],
		'PR-to-RM' => [
			'title' => 'From First PR to Release Manager: A Path into Open Source',
			'iterations' => [
				[
					'conf' => 'FOSSY 2026',
					'loc' => 'Vancouver, Canada',
					'date' => 'August 2026',
					'slides' => '20260806 FOSSY presentation.pdf',
					'blog' => '20260810-fossy-2026',
				],
			],
		],
		'Workshop-PHP-extensions-Rust' => [
			'title' => 'Creating new PHP extensions in Rust',
			'workshop' => true,
			'iterations' => [
				[
					'conf' => 'Longhorn PHP Conference',
					'loc' => 'Austin, Texas',
					'date' => 'October 2026',
					'blog' => '20261019-longhorn-php',
				],
			],
		],
		'PHP2Shell-Tales-Front-Lines' => [
			'title' => 'PHP2Shell: Tales from the Front Lines',
			'keynote' => true,
			'iterations' => [
				[
					'conf' => 'ConFoo Montreal 2027',
					'loc' => 'Montreal, Canada',
					'date' => 'February 2027',
					'upcoming' => true,
				],
			],
		],
	];

	private const PHP_RFCS = [
		'Attributes-on-constants' => [
			'name' => 'Attributes on Constants',
			'link' => 'https://wiki.php.net/rfc/attributes-on-constants',
			'date' => 'November 2024',
			'desc' => 'Adding support for attributes on compile-time constants',
			'status' => 'implemented in PHP 8.5',
		],
		'Final-promoted-properties' => [
			'name' => 'Final Property Promotion',
			'link' => 'https://wiki.php.net/rfc/final_promotion',
			'date' => 'March 2025',
			'desc' => 'Adding support for final modifiers in constructor property promotion',
			'status' => 'implemented in PHP 8.5',
		],
		'#[\DelayedTargetValidation]' => [
			'name' => '#[\DelayedTargetValidation] attribute',
			'link' => 'https://wiki.php.net/rfc/delayedtargetvalidation_attribute',
			'date' => 'June 2025',
			'desc' => 'Delaying compile-time attribute target validation errors with #[\DelayedTargetValidation]',
			'status' => 'implemented in PHP 8.5',
		],
		'FILTER_THROW_ON_FAILURE' => [
			'name' => 'FILTER_THROW_ON_FAILURE',
			'link' => 'https://wiki.php.net/rfc/filter_throw_on_failure',
			'date' => 'July 2025',
			'desc' => 'Add FILTER_THROW_ON_FAILURE flag to the filter extension',
			'status' => 'implemented in PHP 8.5',
		],
		'#[\Deprecated] for traits' => [
			'name' => '#[\Deprecated] for traits',
			'link' => 'https://wiki.php.net/rfc/deprecated_traits',
			'date' => 'July 2025',
			'desc' => 'Support the #[\Deprecated] attribute on traits',
			'status' => 'implemented in PHP 8.5',
		],
		'Debugable Enums' => [
			'name' => 'Debugable Enums',
			'link' => 'https://wiki.php.net/rfc/debugable-enums',
			'date' => 'March 2026',
			'desc' => 'Allow __debugInfo() on enums',
			'status' => 'implemented in PHP 8.6',
		],
		'#[\Override] for class constants' => [
			'name' => '#[\Override] for class constants',
			'link' => 'https://wiki.php.net/rfc/override_constants',
			'date' => 'March 2026',
			'desc' => 'Extend #[\Override] to target class constants',
			'status' => 'implemented in PHP 8.6',
		],
		'ReflectionAttribute::getCurrent()' => [
			'name' => 'Add ReflectionAttribute::getCurrent()',
			'link' => 'https://wiki.php.net/rfc/reflectionattribute-getcurrent',
			'date' => 'April 2026',
			'desc' => 'Add ReflectionAttribute::getCurrent() to connect attributes and targets',
			'status' => 'under discussion',
		],
		'friends' => [
			'name' => 'Friends',
			'link' => 'https://wiki.php.net/rfc/friends',
			'date' => 'May 2026',
			'desc' => 'Add friendship which bypasses visibility restrictions',
			'status' => 'under discussion',
		],
		'#[\Deprecated] for interfaces' => [
			'name' => '#[\Deprecated] for interfaces',
			'link' => 'https://wiki.php.net/rfc/deprecated_interfaces',
			'date' => 'May 2026',
			'desc' => 'Support the #[\Deprecated] attribute on interfaces',
			'status' => 'in draft',
		],
	];

	private const PHP_PACKAGES = [
		'common-phpcs' => [
			'name' => 'danielescherzer/common-phpcs',
			'link' => 'https://packagist.org/packages/danielescherzer/common-phpcs',
			'desc' => 'Collection of common codesniffer standards for my projects',
		],
		'commonmark-ext-pygments-highlighter' => [
			'name' => 'danielescherzer/commonmark-ext-pygments-highlighter',
			'link' => 'https://packagist.org/packages/danielescherzer/commonmark-ext-pygments-highlighter',
			'desc' => 'CommonMark extension for code highlighting with Pygments',
		],
		'define-deprecated' => [
			'name' => 'danielescherzer/define-deprecated',
			'link' => 'https://packagist.org/packages/danielescherzer/define-deprecated',
			'desc' => 'Allow defining deprecated global constants at runtime without dropping PHP <8.5 support',
		],
		'html-builder' => [
			'name' => 'danielescherzer/html-builder',
			'link' => 'https://packagist.org/packages/danielescherzer/html-builder',
			'desc' => 'Tools for building HTML',
		],
	];

	private const RUST_CRATES = [
		'rsphp' => [
			'name' => 'rsphp',
			'link' => 'https://crates.io/crates/rsphp',
			'desc' => 'Utilities to support PHP extensions written in Rust',
		],
		'rsphp-build-tools' => [
			'name' => 'rsphp-build-tools',
			'link' => 'https://crates.io/crates/rsphp-build-tools',
			'desc' => 'Tools to support building FFI bindings for PHP\'s Zend engine',
		],
		'rsphp-macros-c' => [
			'name' => 'rsphp-macros-c',
			'link' => 'https://crates.io/crates/rsphp-macros-c',
			'desc' => 'Rust macros to correspond to PHP\'s C macros',
		],
		'rsphp-macros-rs' => [
			'name' => 'rsphp-macros-rs',
			'link' => 'https://crates.io/crates/rsphp-macros-rs',
			'desc' => 'Rust macros to do not correspond to PHP\'s C macros',
		],
		'rsphp-stub-parser' => [
			'name' => 'rsphp-stub-parser',
			'link' => 'https://crates.io/crates/rsphp-stub-parser',
			'desc' => 'Library for parsing PHP stub files and generating argument information',
		],
		'rsphp-stub-parser-cli' => [
			'name' => 'rsphp-stub-parser-cli',
			'link' => 'https://crates.io/crates/rsphp-stub-parser-cli',
			'desc' => 'Command line interface for parsing PHP stubs and generating argument information',
		],
		'rsphp-sys' => [
			'name' => 'rsphp-sys',
			'link' => 'https://crates.io/crates/rsphp-sys',
			'desc' => 'FFI bindings for PHP',
		],
	];

	public function __construct() {
		parent::__construct();
		$this->head->append(
			FluentHTML::fromTag( 'title' )->addChild( 'Open source' )
		);
	}

	protected function build(): void {
		$this->contentWrapper->append(
			FluentHTML::make( 'h1', [], 'Open source contributions' ),
			FluentHTML::make(
				'p',
				[],
				[
					'I contribute to open-source projects on GitHub as ',
					FluentHTML::make(
						'a',
						[
							'href' => 'https://github.com/DanielEScherzer',
							'target' => '_blank',
							'class' => 'external-link',
						],
						'@DanielEScherzer'
					),
					'.',
				]
			)
		);
		$this->addTalksSection();
		$this->addPHPSection();
		$this->addRustSection();
		$this->addPackagesSection();
		$this->addWebsiteSection();
	}

	private function addTalksSection(): void {
		$this->contentWrapper->append(
			FluentHTML::make( 'h3', [ 'class' => 'subsection-header' ], 'Conference Presentations' ),
			FluentHTML::make(
				'p',
				[],
				[
					<<<END
I have given a few presentation at various open-source-related conferences. The
slides and my post-conference write-ups in my blog are listed below. Note that
even when a presentation is given multiple times, the content changes.
END,
				]
			)
		);
		$makeDetails = static fn ( $details ) => [
			FluentHTML::make( 'em', [], $details['conf'] ),
			'. ',
			$details['loc'],
			', ',
			$details['date'],
			...(
				( $details['upcoming'] ?? false ) ? [ '. Upcoming.' ] :
				[
					'. (',
					...(
						( $details['slides'] ?? false ) ?
							[
								FluentHTML::make(
									'a',
									[ 'href' => './files/' . $details['slides'] ],
									'Slides'
								),
								', ',
							]
							: []
					),
					FluentHTML::make(
						'a',
						[ 'href' => './blog/' . $details['blog'] ],
						'Blog write up'
					),
					')',
				]
			),
		];
		$list = FluentHTML::fromTag( 'ul' );
		foreach ( array_reverse( self::OPEN_SOURCE_PRESENTATIONS ) as $details ) {
			$workshop = ( $details['workshop'] ?? false ) ? '[workshop] ' : '';
			$keynote = ( $details['keynote'] ?? false ) ? '[keynote] ' : '';
			if ( count( $details['iterations'] ) === 1 ) {
				$once = $details['iterations'][0];
				$item = FluentHTML::make(
					'li',
					[],
					[
						$workshop,
						$keynote,
						'"' . $details['title'] . '," ',
						...( $makeDetails( $details['iterations'][0] ) ),
					]
				);
				$list->append( $item );
				continue;
			}
			$iterations = array_map(
				static fn ( $iter ) => FluentHTML::make( 'li', [], $makeDetails( $iter ) ),
				array_reverse( $details['iterations'] )
			);
			$item = FluentHTML::make(
				'li',
				[],
				[
					$workshop,
					'"' . $details['title'] . '"',
					FluentHTML::make( 'ul', [], $iterations ),
				]
			);
			$list->append( $item );
		}
		$this->contentWrapper->append( $list );
	}

	private function addPHPSection(): void {
		$reflectionLink = self::makeLink(
			'https://www.php.net/manual/en/book.reflection.php',
			'Reflection extension'
		);
		$blogLink85 = FluentHTML::make(
			'a',
			[ 'href' => '/Blog/20250417-php85-release-manager' ],
			'my blog post'
		);
		$blogLink86 = FluentHTML::make(
			'a',
			[ 'href' => '/Blog/20260416-php86-release-manager' ],
			'blog post'
		);
		$this->contentWrapper->append(
			FluentHTML::make( 'h3', [ 'class' => 'subsection-header' ], 'PHP' ),
			FluentHTML::make(
				'p',
				[],
				[
					<<<END
I started contributing to the PHP source in August 2024, working primarily on
bug fixes, improvements to the 
END,
					$reflectionLink,
					<<<END
 and various cleanup. In March 2025, I requested and was granted access to make
direct changes (and approve others' changes) to PHP. I also became the official
maintainer of the reflection extension.
END,
				]
			),
			FluentHTML::make(
				'p',
				[],
				[
					<<<END
Also in March 2025, I volunteered to serve as one of the release managers for
the then-subsequent version of PHP, PHP 8.5. In April, the community voted to
decide between the volunteers (luckily there were plenty of candidates) and I
was one of the two "rookie" candidates chosen to help with the release. You can
read more in 
END,
					$blogLink85,
					'.',
					<<<END
 I subsequently volunteered to serve as the "veteran" release manager for the PHP
8.6 release cycle (
END,
					$blogLink86,
					').',
				]
			),
			FluentHTML::make(
				'p',
				[],
				<<<END
PHP uses a process of requests for comment when proposing and implementing major
changes; my RFCs include:
END
			),
		);
		$list = FluentHTML::fromTag( 'ul' );
		foreach ( array_reverse( self::PHP_RFCS ) as $details ) {
			$item = FluentHTML::make(
				'li',
				[],
				[
					$details['date'] . ': ',
					self::makeLink( $details['link'], $details['name'] ),
					' - ',
					$details['desc'],
					' (',
					$details['status'],
					')',
				]
			);
			$list->append( $item );
		}
		$this->contentWrapper->append( $list );
	}

	private function addRustSection(): void {
		$referenceLink = self::makeLink( 'https://doc.rust-lang.org/reference/', 'Rust Reference' );
		$thanksLink = self::makeLink( 'https://thanks.rust-lang.org/', 'thanks.rust-lang.org' );
		$git2Link = self::makeLink( 'https://crates.io/crates/git2', 'git2 crate' );
		$blogLink = FluentHTML::make(
			'a',
			[ 'href' => '/Blog/20261204-rust-team' ],
			'blog post'
		);
		// First Rust PR: https://github.com/rust-lang/reference/pull/2105
		// Ignoring rust-lang/blog.rust-lang.org#1714 and
		// rust-lang/this-week-in-rust#7162 since those are typo fixes in blogs
		$this->contentWrapper->append(
			FluentHTML::make( 'h3', [ 'class' => 'subsection-header' ], 'Rust' ),
			FluentHTML::make(
				'p',
				[],
				[
					<<<END
I started contributing to the Rust Project in December 2025, working primarily
on improving the 
END,
					$referenceLink,
					', the ',
					$thanksLink,
					' tooling, and the ',
					$git2Link,
					<<<END
. In December of 2026, I officially became a part of the Rust Project as an
inaugural member of the "Reference contributors" team (
END,
					$blogLink,
					').',
				]
			),
		);
	}

	private function addPackagesSection(): void {
		$this->contentWrapper->append(
			FluentHTML::make( 'h3', [ 'class' => 'subsection-header' ], 'Packages' ),
			FluentHTML::make(
				'p',
				[],
				<<<END
I have also written multiple open-source PHP and Rust packages - though some are
currently primarily used by me, I am a firm supporter of open-source code and
figured that they might be useful to others. The packages that I have created
so far are:
END,
			),
		);
		$makeItem = static fn ( $details ) => FluentHTML::make(
			'li',
			[],
			[
				self::makeLink( $details['link'], $details['name'] ),
				' - ',
				$details['desc'],
			]
		);
		$phpList = FluentHTML::fromTag( 'ul' );
		foreach ( self::PHP_PACKAGES as $details ) {
			$phpList->append( $makeItem( $details ) );
		}
		$rustList = FluentHTML::fromTag( 'ul' );
		foreach ( self::RUST_CRATES as $details ) {
			$rustList->append( $makeItem( $details ) );
		}
		$this->contentWrapper->append(
			FluentHTML::make( 'h4', [ 'class' => 'subsection-header' ], 'PHP Packages' ),
			$phpList,
			FluentHTML::make( 'h4', [ 'class' => 'subsection-header' ], 'Rust crates' ),
			$rustList,
		);
	}

	private function addWebsiteSection(): void {
		$this->contentWrapper->append(
			FluentHTML::make( 'h3', [ 'class' => 'subsection-header' ], 'Website' ),
			FluentHTML::make(
				'p',
				[],
				[
					<<<END
The source code for my website is also public, in case the code is useful to
others. The actual text about me is probably not going to be relevant, but my
setup, configuration, and style pages may be useful. See the code 
END,
					self::makeLink( 'https://github.com/DanielEScherzer/website-content', 'here' ),
					'.',
				]
			),
		);
	}

	private static function makeLink( string $href, string $text ): FluentHTML {
		return FluentHTML::make(
			'a',
			[
				'href' => $href,
				'target' => '_blank',
				'class' => 'external-link',
			],
			$text
		);
	}

}
