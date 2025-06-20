<?php
namespace MediaWiki\Extension\PageDescriptions\Handlers;

use FormatJson;
use MediaWiki\Config\Config;
use MediaWiki\Html\Html;
use MediaWiki\MainConfigNames;
use MediaWiki\Output\OutputPage;
use MediaWiki\Title\Title;
use Skin;

class StructuredDataHandler implements
    \MediaWiki\Hook\BeforePageDisplayHook
{
    public function __construct(
        private readonly Config $config
    ) { }

    /**
     * Inserts structured data into a page.
     * @param OutputPage $out
     * @param Skin $skin
     */
    public function onBeforePageDisplay( $out, $skin ): void {
        if ( !$out->getTitle() ) {
            return;
        }

        $structuredData = $this->makeStructuredData( $out );
        if ( $structuredData ) {
            $out->addHeadItem( 'StructuredData', Html::rawElement(
                'script',
                [ 'type' => 'application/ld+json' ],
                FormatJson::encode( $structuredData, false, FormatJson::UTF8_OK )
            ) );
        }
    }

    /**
     * Constructs structured data for an OutputPage.
     *
     * Currently only produces sitelinks search boxes on the main page.
     *
     * TODO: article structured data
     *
     * @param OutputPage $out
     * @return array|null
     */
    private function makeStructuredData( OutputPage $out ): ?array {
        $articlePath = $this->config->get( MainConfigNames::ArticlePath );
        $canonicalServer = $this->config->get( MainConfigNames::CanonicalServer );
        $siteName = $this->config->get( MainConfigNames::Sitename );

        $mpTitle = Title::newMainPage();
        $mpNameMsg = wfMessage( 'pagetitle-view-mainpage' );
        $mpNameText = $mpNameMsg->isDisabled() ? $siteName : $mpNameMsg->text();

        if ( $out->getTitle()->isMainPage() ) {
            return [
                '@context'        => 'https://schema.org',
                '@type'           => 'WebSite',
                'name'            => $mpNameText,
                'alternateName'   => array_unique( array_filter( [
                    // Repeat the main name, it probably can't hurt
                    $mpNameText,
                    // Use just the site name
                    $siteName,
                    // Experiment: append ".gg" if site name ends with "Wiki"
                    str_ends_with( $mpNameText, ' Wiki' ) ? "$mpNameText.gg" : null,
                    // Google strongly considers alternate names when it doesn't like the preferred name for whatever
                    // reason. Set it to the domain name.
                    preg_replace( '/^https?:\/\//', '', $canonicalServer )
                ] ) ),
                'url'             => $mpTitle->getFullURL( proto: PROTO_CANONICAL ),
                'logo'            => $this->getWikiLogoData(),
                'publisher'       => $this->getPublisherData(),
                'potentialAction' => [
                    '@type'       => 'SearchAction',
                    'target'      => wfAppendQuery(
                        $canonicalServer . str_replace( '$1', 'Special:Search', $articlePath ),
                        'search={search_term_string}'
                    ),
                    'query-input' => 'required name=search_term_string',
                ],
            ];
        } else {
            return [
                '@context'         => 'https://schema.org',
                '@type'            => 'Article',
                'name'             => $out->getHTMLTitle(),
                'headline'         => $out->getHTMLTitle(),
                'mainEntityOfPage' => strip_tags( $out->getPageTitle() ),
                'url'              => $out->getTitle()->getFullURL( proto: PROTO_CANONICAL ),
                'author'           => [
                    '@type'        => 'Organization',
                    'name'         => $mpNameText,
                    'url'          => $mpTitle->getFullURL( proto: PROTO_CANONICAL ),
                    'logo'         => $this->getWikiLogoData(),
                ],
                'publisher'        => $this->getPublisherData(),
            ];
        }

        return null;
    }

    private function getWikiLogoData(): array {
        return [
            '@type' => 'ImageObject',
            'url'   => $this->config->get( MainConfigNames::Logo ),
        ];
    }

    private function getPublisherData(): array {
        return [
            '@type'     => 'Organization',
            'name'      => $this->config->get( 'PageDescPublisherName' ),
            'url'       => $this->config->get( 'PageDescPublisherUrl' ),
            'logo'      => [
                '@type' => 'ImageObject',
                'url'   => $this->config->get( 'PageDescPublisherLogo' ),
            ],
            'sameAs'    => $this->config->get( 'PageDescPublisherSocials' ),
        ];
    }
}
