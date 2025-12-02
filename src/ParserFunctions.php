<?php
namespace MediaWiki\Extension\PageDescriptions;

use MediaWiki\Parser\Parser;
use MediaWiki\Parser\PPFrame;
use MediaWiki\Title\Title;
use RepoGroup;

final class ParserFunctions {
	public function __construct(
        private readonly RepoGroup $repoGroup
    ) { }

    public function setMainImage( Parser $parser, PPFrame $frame, array $args ): string {
        $fileName = $args[0] ?? null;
        if ( !$fileName ) {
            return '';
        }

        $isQuiet = trim( $frame->expand( $args[1] ?? '' ) ) === 'quiet';

        $psd = PageSummaryData::getOrCreate( $parser );

        // Expand any wikitext in the input
        $fileName = $frame->expand( $fileName );
        $fileTitle = Title::newFromText( $fileName, NS_FILE );

        if ( $fileTitle ) {
            $isGood = $psd->setMainThumbnailTitle( $fileTitle );
            $file = $isGood ? $this->repoGroup->findFile( $fileTitle ) : false;
            if ( $file ) {
                $parser->getOutput()->addImage( $fileTitle, $file->getTimestamp(), $file->getSha1() );
            } else {
                $parser->getOutput()->addImage( $fileTitle, false, false );
            }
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
        $fileTitle = Title::newFromText( $fileName, NS_FILE );

        if ( $fileTitle ) {
            $isGood = $psd->setSearchThumbnailTitle( $fileTitle );
            $file = $isGood ? $this->repoGroup->findFile( $fileTitle ) : false;
            if ( $file ) {
                $parser->getOutput()->addImage( $fileTitle, $file->getTimestamp(), $file->getSha1() );
            } else {
                $parser->getOutput()->addImage( $fileTitle, false, false );
            }
        }

        return '';
    }
}
