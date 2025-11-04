<?php

namespace MediaWiki\Extension\PageDescriptions;

use MediaWiki\Parser\ParserOutput;
use MediaWiki\Title\Title;

final class DisplayTitleHelper {
	public static function get( Title $title, ParserOutput $parserOutput ): string {
		$displaytitle = $parserOutput->getPageProperty( 'displaytitle' );
        if ( $displaytitle ) {
            return strip_tags( $displaytitle );
        }
        
		return htmlspecialchars( $title->getPrefixedText(), ENT_NOQUOTES );
	}
}
