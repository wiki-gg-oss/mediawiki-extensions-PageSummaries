<?php
namespace MediaWiki\Extension\PageDescriptions;

use MediaWiki\Parser\Parser;
use MediaWiki\Parser\PPFrame;
use MediaWiki\Title\Title;

final class ParserFunctions {
    public function setMainImage( Parser $parser, PPFrame $frame, array $args ): string {
        $fileName = $args[0] ?? null;
        if ( !$fileName ) {
            return '';
        }

        $isQuiet = trim( $frame->expand( $args[1] ?? '' ) ) === 'quiet';

        // Expand any wikitext in the input
        $fileName = $frame->expand( $fileName );

        $parserOutput = $parser->getOutput();

        // If the image has already been set, just return the input again
        if ( PageThumbnail::isSet( $parserOutput ) ) {
            return $isQuiet ? '' : $fileName;
        }

        // Try to set the image
        $fileTitle = Title::newFromText( $fileName, NS_FILE );
        PageThumbnail::setOnParserOutput( $parserOutput, $fileTitle );

        return $isQuiet ? '' : $fileName;
    }
}
