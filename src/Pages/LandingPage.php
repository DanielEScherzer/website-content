<?php
declare( strict_types = 1 );

namespace DanielWebsite\Pages;

use DanielEScherzer\HTMLBuilder\FluentHTML;
use DanielEScherzer\HTMLBuilder\RawHTML;
use DanielWebsite\Blog\BlogDisplay;
use DanielWebsite\Blog\BlogPostStore;
use DanielWebsite\Blog\BlogTags;
use DanielWebsite\SitemapEntry;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Query;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

#[SitemapEntry( '' )]
#[SitemapEntry( 'Home' )]
class LandingPage extends BasePage {

	public function __construct() {
		parent::__construct();
		$this->head->append(
			FluentHTML::fromTag( 'title' )->addChild( 'Home' )
		);
		// Not on staging where it wouldn't make sense, but yes in tests
		if ( !getenv( 'DANIEL_WEBSITE_STAGING' )
			|| defined( 'PHPUNIT_TESTS_RUNNING' )
		) {
			$this->head->append(
				FluentHTML::fromTag( 'link' )
					->setAttribute( 'rel', 'canonical' )
					->setAttribute( 'href', 'https://scherzer.dev/' )
			);
		}
	}

	protected function build(): void {
		$this->contentWrapper->append(
			FluentHTML::make( 'h1', [], 'Home' ),
			FluentHTML::make(
				'p',
				[],
				<<<END
Welcome to Daniel Scherzer's personal website. I am a software engineer with
experience working in PHP, C, Rust, JavaScript, Python, and other languages.
END
			),
			FluentHTML::make(
				'p',
				[],
				[
					<<<END
I completed my undergraduate education at Tufts University, double majoring in
Computer Science and Political Science and graduating 
END,
					FluentHTML::make( 'em', [], 'magna cum laude' ),
					<<<END
 with a Bachelor of Science degree. As part of my work in Computer Science, I
chose to write an honors thesis in my senior year, see 
END,
					FluentHTML::make(
						'a',
						[ 'href' => './Thesis' ],
						'here'
					),
					<<<END
 for details. I continued at Tufts for graduate school, graduating with a Master
of Science in Computer Science degree.
END,
				]
			),
			FluentHTML::make(
				'p',
				[],
				[
					<<<END
In my free time, I contribute to various open-source projects including PHP and
Rust. I serve as a release manager for PHP 8.5 (where I am one of two "rookie"
release managers) and for PHP 8.6 (where I am the "veteran" release manager).
I also contribute to PHP as a developer, and as the maintainer of the built-in
Reflection extension. I am a part of Rust's "Reference contributors" team, and
also contribute to other parts of the Rust project.
END,
				]
			),
			FluentHTML::make(
				'p',
				[],
				<<<END
See the links in the navigation bar above for more information about my
experience.
END
			),
		);

		$linkedinLink = FluentHTML::make(
			'a',
			[
				'href' => 'https://www.linkedin.com/in/daniel-e-scherzer/',
				'target' => '_blank',
				'class' => 'external-link',
			],
			'LinkedIn'
		);
		$list = FluentHTML::make(
			'ul',
			[],
			[
				FluentHTML::make( 'li', [], $linkedinLink ),
				FluentHTML::make(
					'li',
					[],
					[
						'Email: ',
						FluentHTML::make(
							'code',
							[],
							'daniel.e.scherzer@gmail.com'
						),
					]
				),
			]
		);
		$this->contentWrapper->append(
			FluentHTML::make( 'h2', [ 'class' => 'subsection-header' ], 'Contact' ),
			$list
		);

		$store = new BlogPostStore();
		$posts = $store->listBlogPosts();
		$latestPost = reset( $posts );

		// Use `League\CommonMark` library for parsing, since I write all of
		// the blog posts no need to escape unsecure stuff
		$env = BlogDisplay::makeCommonMarkEnv( $latestPost );

		$parser = new MarkdownParser( $env );
		$renderer = new HtmlRenderer( $env );

		$parsedResult = $parser->parse( $latestPost->markdown );

		// For any links in the first paragraph of a blog post that are
		// relative to the blog post, adjust the paths
		$links = ( new Query() )
			->where( Query::type( Link::class ) )
			->findAll( $parsedResult );
		foreach ( $links as $link ) {
			$url = $link->getUrl();
			if ( str_starts_with( $url, './' ) ) {
				$link->setUrl( './Blog/' . substr( $url, 2 ) );
			}
		}

		$firstHeading = ( new Query() )
			->where( Query::type( Heading::class ) )
			->findOne( $parsedResult );
		$firstHeading = $renderer->renderNodes( $firstHeading->children() );

		$firstParagraph = ( new Query() )
			->where( Query::type( Paragraph::class ) )
			->findOne( $parsedResult );
		$firstParagraph = $renderer->renderNodes( $firstParagraph->children() );

		$this->addStyleSheet( 'blog-styles.css' );
		$this->contentWrapper->append(
			FluentHTML::make( 'h2', [ 'class' => 'subsection-header' ], 'Blog' ),
			FluentHTML::make(
				'p',
				[],
				[
					'I also have a blog. You can see a full index of my posts ',
					FluentHTML::make( 'a', [ 'href' => '/Blog' ], 'here' ),
					'. My latest blog post is: ',
				]
			)
		);

		$tags = $latestPost->getTags();
		$previewClasses = [ 'blog-preview' ];
		if ( $tags ) {
			$tags = FluentHTML::make(
				'div',
				[ 'class' => 'blog-tags' ],
				BlogTags::getListForTags( $tags ),
			);
			$previewClasses[] = 'blog-preview--has-tags';
		}
		$this->contentWrapper->append(
			FluentHTML::make(
				'div',
				[ 'class' => $previewClasses ],
				[
					FluentHTML::make( 'h3', [], new RawHTML( $firstHeading ) ),
					FluentHTML::make(
						'span',
						[ 'class' => 'blog-preview-date' ],
						$latestPost->date->format( 'l, d F Y' )
					),
					$tags ? $tags : '',
					FluentHTML::make(
						'p',
						[],
						[
							new RawHTML( $firstParagraph ),
							' ',
							FluentHTML::make(
								'a',
								[ 'href' => '/Blog/' . $latestPost->slug ],
								'Continue reading...'
							),
						]
					),
				]
			)
		);
	}

}
