<?php
namespace MediaWiki\Extension\PageDescriptions;

use MediaWiki\MediaWikiServices;
use MediaWiki\Parser\ParserOutput;
use MediaWiki\Title\Title;
use PageImages\PageImages;

class PageThumbnail {
    public const EXTENSION_DATA_KEY = 'PageDesc:UserMainImage';
    public const EXTENSION_DATA_KEY_PITMP = 'PageDesc:PInfMainImage';
    public const PAGEPROPS_DATA_KEY = 'thumb';

    public static function getFromParserOutput( Title $title, ParserOutput $parserOutput ): ?string {
        $ours = $parserOutput->getPageProperty( self::PAGEPROPS_DATA_KEY );
        if ( $ours ) {
            return $ours;
        }

        if ( class_exists( PageImages::class ) ) {
            $pi = PageImages::getPageImage( $title );
            if ( $pi ) {
                return $pi->getTitle()->getDBkey();
            }
        }

        return null;
    }

    public static function isSet( ParserOutput $parserOutput ): bool {
        return $parserOutput->getPageProperty( self::PAGEPROPS_DATA_KEY ) !== null;
    }

    public static function setOnParserOutput( ParserOutput $parserOutput, ?Title $fileTitle ): void {
        if ( $fileTitle && $fileTitle->inNamespace( NS_FILE ) ) {
            $parserOutput->setPageProperty( self::PAGEPROPS_DATA_KEY, $fileTitle->getDBkey() );
        }
    }

    public static function setPiFallbackCandidateTemp( ParserOutput $parserOutput, ?Title $fileTitle ): void {
        if ( $parserOutput->getExtensionData( self::EXTENSION_DATA_KEY_PITMP ) !== null ) {
            return;
        }

        if ( $fileTitle && $fileTitle->inNamespace( NS_FILE ) ) {
            $parserOutput->setExtensionData( self::EXTENSION_DATA_KEY_PITMP, $fileTitle->getDBkey() );
        }
    }
}
