<?php
namespace MediaWiki\Extension\PageDescriptions\Handlers\Content;

use MediaWiki\Content\Content;
use MediaWiki\Extension\PageDescriptions\ExportedPagePropKeys;
use MediaWiki\Extension\PageDescriptions\PageSummaryData;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Revision\RevisionLookup;
use MediaWiki\Title\Title;

final class ParserOutputUpdateHandler implements
    \MediaWiki\Content\Hook\ContentAlterParserOutputHook
{
    public const PUBLISHED_DATE_KEY = 'PageDesc:PublishedTs';

	public function __construct(
        private readonly RevisionLookup $revisionLookup
    ) { }

	/**
	 * @param Content $content Content to render
	 * @param Title $title Title of the page, as context
	 * @param ParserOutput $parserOutput ParserOutput to manipulate
	 * @return bool|void True or no return value to continue or false to abort
	 */
	public function onContentAlterParserOutput( $content, $title, $parserOutput ) {
        if ( !$title->canExist() ) {
            return;
        }

        // Cache first revision publication date
        if ( $parserOutput->getExtensionData( self::PUBLISHED_DATE_KEY ) === null ) {
            $revisionRecord = $this->revisionLookup->getFirstRevision( $title );
            $ts = $revisionRecord?->getTimestamp();
            $parserOutput->setExtensionData( self::PUBLISHED_DATE_KEY, $ts );
        }

        $psd = PageSummaryData::getOrCreate( $parserOutput );

        // Populate PageSummaryData with external extensions' data
        // Description2
        if ( !$psd->getDescription() ) {
            $psd->setDescription( $parserOutput->getPageProperty( 'description' ) );
        }
        // PageImages
        if ( !$psd->getMainThumbnailName() ) {
            foreach ( [
                'page_image',
                'page_image_free',
            ] as $possiblePropName ) {
                $pThumb = $parserOutput->getPageProperty( $possiblePropName );
                if ( $pThumb ) {
                    $psd->setMainThumbnailName( $pThumb, true );
                }
            }
        }

        // Export PageSummaryData fields as page properties
        // TODO: uncomment after Description2 is integrated
        // if ( $psd->getDescription() ) {
        //     $parserOutput->setPageProperty( ExportedPagePropKeys::DESCRIPTION->value, $psd->getDescription() );
        // }
        if ( $psd->getMainThumbnailName() ) {
            $parserOutput->setPageProperty( ExportedPagePropKeys::MAIN_THUMB->value, $psd->getMainThumbnailName() );
        }
        if ( $psd->getSearchThumbnailName() && ( $psd->getSearchThumbnailName() !== $psd->getMainThumbnailName() ) ) {
            $parserOutput->setPageProperty( ExportedPagePropKeys::SEARCH_THUMB->value, $psd->getSearchThumbnailName() );
        }
    }
}
