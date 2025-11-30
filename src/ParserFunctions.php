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

        $psd = PageSummaryData::getOrCreate( $parser );

        // Expand any wikitext in the input
        $fileName = $frame->expand( $fileName );
        $fileTitle = Title::newFromText( $fileName, NS_MEDIA );

        if ( $fileTitle ) {
            $psd->setMainThumbnailTitle( $fileTitle );
        }

        // Shout the input back (Extension:OpenGraphMeta compatibility - though `quiet` is ours!)
        return $isQuiet ? '' : $fileName;
    }

    public function setSearchImage( Parser $parser, PPFrame $frame, array $args ): string {
        $fileName = $args[0] ?? null;
        if ( !$fileName ) {
            return '';
        }

        $psd = PageSummaryData::getOrCreate( $parser );

        // Expand any wikitext in the input
        $fileName = $frame->expand( $fileName );
        $fileTitle = Title::newFromText( $fileName, NS_MEDIA );

        if ( $fileTitle ) {
            $psd->setSearchThumbnailTitle( $fileTitle );
        }

        return '';
    }
}
