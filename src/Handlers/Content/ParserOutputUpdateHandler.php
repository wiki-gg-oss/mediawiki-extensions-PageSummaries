<?php
namespace MediaWiki\Extension\PageDescriptions\Handlers\Content;

use MediaWiki\Content\Content;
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

        $revisionRecord = $this->revisionLookup->getFirstRevision( $title );
        $ts = $revisionRecord?->getTimestamp();
        $parserOutput->setExtensionData( self::PUBLISHED_DATE_KEY, $ts );
    }
}
