<?php

namespace MediaWiki\Extension\PageDescriptions;

use MediaWiki\Parser\ParserOutput;
use MediaWiki\Title\Title;

final class DisplayTitleHelper {
	public static function get( Title $title, ParserOutput $parserOutput ): string {
		$title = $parserOutput->getPageProperty( 'displaytitle' );
        if ( $title ) {
            return strip_tags( $title );
        }
        
		return htmlspecialchars( $title->getPrefixedText(), ENT_NOQUOTES );
	}
}
