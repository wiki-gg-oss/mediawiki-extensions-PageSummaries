<?php
namespace MediaWiki\Extension\PageDescriptions;

use MediaWiki\Parser\ParserOutput;
use MediaWiki\Title\Title;

class PageThumbnail {
    public const EXTENSION_DATA_KEY = 'PageDesc:UserMainImage';
    public const PAGEPROPS_DATA_KEY = 'thumb';

    public static function getFromParserOutput( ParserOutput $parserOutput ): ?string {
        return $parserOutput->getPageProperty( self::PAGEPROPS_DATA_KEY );
    }

    public static function setOnParserOutput( ParserOutput $parserOutput, ?Title $fileTitle ): void {
        if ( $fileTitle && $fileTitle->inNamespace( NS_FILE ) ) {
            $parserOutput->setPageProperty( self::PAGEPROPS_DATA_KEY, $fileTitle->getDBkey() );
        }
    }
}
