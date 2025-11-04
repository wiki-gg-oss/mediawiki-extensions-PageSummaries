<?php
namespace MediaWiki\Extension\PageDescriptions\Handlers\Content;

use MediaWiki\Extension\PageDescriptions\ParserFunctions;
use Parser;

final class ParserHandler implements
    \MediaWiki\Hook\ParserFirstCallInitHook
{
    private readonly ParserFunctions $implementation;

	public function __construct() {
        $this->implementation = new ParserFunctions();
    }

	public function onParserFirstCallInit( $parser ) {
		$parser->setFunctionHook( 'setmainimage', [ $this->implementation, 'setMainImage' ],
            Parser::SFH_OBJECT_ARGS );
		$parser->setFunctionHook( 'setsearchimage', [ $this->implementation, 'setSearchImage' ],
            Parser::SFH_OBJECT_ARGS );
    }
}
