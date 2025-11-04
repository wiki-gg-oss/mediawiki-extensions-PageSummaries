<?php
namespace MediaWiki\Extension\PageDescriptions\Handlers\Content;

use MediaWiki\Content\Content;
use MediaWiki\Extension\PageDescriptions\PageThumbnail;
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

        // Handle fallback thumbnail from PortableInfoboxes
        if ( !$parserOutput->getPageProperty( PageThumbnail::PAGEPROPS_DATA_KEY ) ) {
            $fallbackThumbKey = $parserOutput->getExtensionData( PageThumbnail::EXTENSION_DATA_KEY_PITMP );
            if ( $fallbackThumbKey ) {
                $parserOutput->setPageProperty( PageThumbnail::PAGEPROPS_DATA_KEY, $fallbackThumbKey );
            }
        }
    }
}
