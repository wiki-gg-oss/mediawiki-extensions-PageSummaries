<?php
namespace MediaWiki\Extension\PageDescriptions\Handlers\Emitters;

use FormatJson;
use MediaWiki\Config\Config;
use MediaWiki\Extension\PageDescriptions\Handlers\Content\ParserOutputUpdateHandler;
use MediaWiki\Extension\PageDescriptions\PageSummary;
use MediaWiki\Extension\PageDescriptions\PageThumbnail;
use MediaWiki\Html\Html;
use MediaWiki\MainConfigNames;
use MediaWiki\Output\OutputPage;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Revision\RevisionLookup;
use MediaWiki\Title\Title;
use RepoGroup;

class StructuredDataHandler implements
    \MediaWiki\Output\Hook\OutputPageParserOutputHook
{
    public function __construct(
        private readonly Config $config,
        private readonly RepoGroup $repoGroup,
        private readonly RevisionLookup $revisionLookup
    ) { }

    /**
	 * @param OutputPage $outputPage
	 * @param ParserOutput $parserOutput ParserOutput instance being added in $outputPage
	 * @return void This hook must not abort, it must return no value
	 */
	public function onOutputPageParserOutput( $outputPage, $parserOutput ): void {
        if ( !$outputPage->getTitle() || !$outputPage->getTitle()->canExist() ) {
            return;
        }

        if ( array_key_exists( 'jsonld', $outputPage->getHeadItemsArray() ) ) {
            return;
        }

        $structuredData = $this->makeStructuredData( $outputPage, $parserOutput );
        if ( $structuredData ) {
            $outputPage->addHeadItem( 'StructuredData', Html::rawElement(
                'script',
                [ 'type' => 'application/ld+json' ],
                FormatJson::encode( $structuredData, false, FormatJson::UTF8_OK )
            ) );
        }
    }

    /**
     * Constructs structured data for an OutputPage.
     */
    private function makeStructuredData( OutputPage $out, ParserOutput $parserOutput ): ?array {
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
                'alternateName'   => array_values( array_unique( array_filter( [
                    // Repeat the main name, it probably can't hurt
                    $mpNameText,
                    // Use just the site name
                    $siteName,
                    // Experiment: append ".gg" if site name ends with "Wiki"
                    str_ends_with( $mpNameText, ' Wiki' ) ? "$mpNameText.gg" : null,
                    // Google strongly considers alternate names when it doesn't like the preferred name for whatever
                    // reason. Set it to the domain name.
                    preg_replace( '/^https?:\/\//', '', $canonicalServer )
                ] ) ) ),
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
            $dynamicMeta = [];

            // For regular pages, look up #setmainimage value
            // TODO: need to integrate PageImages in some way
            $thumbKey = PageThumbnail::getFromParserOutput( $out->getTitle(), $parserOutput );
            // Now look up the file...
            $thumbFile = $thumbKey ? $this->repoGroup->findFile( $thumbKey ) : null;
            // Now add the property if the file exists
            if ( $thumbFile && $thumbFile->exists() ) {
                $dynamicMeta['image'] = [
                    '@type' => 'ImageObject',
                    'url'   => $thumbFile->createThumb( 1200, 630 ),
                ];
            }

            $summary = PageSummary::getFromParserOutput( $parserOutput );
            if ( $summary ) {
                $dynamicMeta['description'] = $summary;
            }

            // Now add publication dates...
            $pubTs = $this->getFirstRevisionTimestamp( $out, $parserOutput );
            if ( $pubTs ) {
                $dynamicMeta['datePublished'] = wfTimestamp( TS_ISO_8601, $pubTs );
            }
            $modTs = $out->getRevisionTimestamp();
            if ( $modTs ) {
                $dynamicMeta['dateModified'] = wfTimestamp( TS_ISO_8601, $modTs );
            }

            return [
                '@context'         => 'https://schema.org',
                '@type'            => 'Article',
                'name'             => $out->getHTMLTitle(),
                'headline'         => $out->getHTMLTitle(),
                'mainEntityOfPage' => strip_tags( $out->getPageTitle() ),
                'url'              => $out->getTitle()->getFullURL( proto: PROTO_CANONICAL ),
                ...$dynamicMeta,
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

    private function getFirstRevisionTimestamp( OutputPage $out, ParserOutput $parserOutput ): ?string {
        $cachedTs = $parserOutput->getExtensionData( ParserOutputUpdateHandler::PUBLISHED_DATE_KEY );
        if ( $cachedTs ) {
            return $cachedTs;
        }

        $revisionRecord = $this->revisionLookup->getFirstRevision( $out->getTitle() );
        return $revisionRecord?->getTimestamp();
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
