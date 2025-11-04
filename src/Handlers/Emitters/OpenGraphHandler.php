<?php
namespace MediaWiki\Extension\PageDescriptions\Handlers\Emitters;

use MediaWiki\Config\Config;
use MediaWiki\Context\IContextSource;
use MediaWiki\Extension\PageDescriptions\DisplayTitleHelper;
use MediaWiki\Extension\PageDescriptions\PageSummary;
use MediaWiki\Extension\PageDescriptions\PageSummaryData;
use MediaWiki\Extension\PageDescriptions\PageThumbnail;
use MediaWiki\Html\Html;
use MediaWiki\MainConfigNames;
use MediaWiki\Output\OutputPage;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Title\Title;
use MediaWiki\Utils\UrlUtils;
use RepoGroup;

final class OpenGraphHandler implements
    \MediaWiki\Output\Hook\OutputPageParserOutputHook
{
    public function __construct(
        private readonly Config $config,
        private readonly UrlUtils $urlUtils,
        private readonly RepoGroup $repoGroup
    ) { }

	/**
	 * @param OutputPage $outputPage
	 * @param ParserOutput $parserOutput ParserOutput instance being added in $outputPage
	 * @return void This hook must not abort, it must return no value
	 */
	public function onOutputPageParserOutput( $outputPage, $parserOutput ): void {
        if ( array_key_exists( 'pagedesc:og:type', $outputPage->getHeadItemsArray() ) ) {
            return;
        }

        if ( !$outputPage->getTitle() || !$outputPage->getTitle()->canExist() ) {
            return;
        }
        
        $props = $this->produceOpenGraphProperties(
            $outputPage,
            $outputPage->getTitle(),
            $parserOutput
        );
        foreach ( $props as $key => $value ) {
            if ( $value ) {
                $outputPage->addHeadItem(
                    "pagedesc:og:$key",
                    Html::element( 'meta', [
                        'property' => $key,
                        'content' => $value
                    ] )
                );
            }
        }
    }

    private function produceOpenGraphProperties(
        IContextSource $context,
        Title $title,
        ParserOutput $parserOutput
    ): array {
        $results = [];

        $psd = PageSummaryData::get( $parserOutput, allowRetrofit: true );

        $isMainPage = $title->isMainPage();

        // Output title properties
        if ( $isMainPage ) {
            $results['og:type'] = 'website';
            $results['og:title'] = $context->msg( 'opengraphmeta-site-name' )->parse();
        } else {
            $results['og:type'] = 'article';
            $results['og:title'] = DisplayTitleHelper::get( $title, $parserOutput );
            $results['og:site_name'] = $context->msg( 'opengraphmeta-site-name' )->parse();
        }
        
        // Add canonical URL
        $results['og:url'] = $title->getFullURL( proto: PROTO_CANONICAL );

        // Handle the page image
        if ( $isMainPage ) {
            // For the main pages, only output the wiki's logo
            $results['og:image'] = $this->config->get( MainConfigNames::Logo );
        } else {
            // For regular pages, look up #setmainimage value
            $thumbKey = $psd->getMainThumbnailName();
            // Now look up the file...
            $thumbFile = $thumbKey ? $this->repoGroup->findFile( $thumbKey ) : null;
            // Now add the property if the file exists
            if ( $thumbFile && $thumbFile->exists() ) {
                // Either of the axes should be 1200px
                $thumbMto = $thumbFile->transform( [ 'width' => 1200, 'height' => 1200 ] );
                if ( $thumbMto ) {
                    $results['og:image'] = $this->urlUtils->expand( $thumbMto->getUrl(), PROTO_CANONICAL );
                    $results['og:image:width'] = (string)$thumbMto->getWidth();
                    $results['og:image:height'] = (string)$thumbMto->getHeight();
                }
            }
        }

        // Handle the summary (requires Description2)
        $summary = $psd->getDescription();
        if ( $summary ) {
            $results['og:description'] = $summary;
        }

        // Make sure to expand og:image's URL
        if ( isset( $results['og:image'] ) ) {
            $results['og:image'] = $this->urlUtils->expand( $results['og:image'], PROTO_CANONICAL );
        }

        return $results;
    }
}
