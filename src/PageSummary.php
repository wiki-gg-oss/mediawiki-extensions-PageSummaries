<?php
namespace MediaWiki\Extension\PageDescriptions;

use MediaWiki\Parser\ParserOutput;

class PageSummary {
    public const EXTENSION_DATA_KEY = 'PageDesc:UserSummary';
    public const PAGEPROPS_DATA_KEY = 'description';

    public static function getFromParserOutput( ParserOutput $parserOutput ): ?string {
        return $parserOutput->getPageProperty( self::PAGEPROPS_DATA_KEY );
    }
}
