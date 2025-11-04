<?php

namespace MediaWiki\Extension\PageDescriptions;

enum ExportedPagePropKeys: string {
    case MAIN_THUMB = 'thumb';
    case SEARCH_THUMB = 'searchThumb';
    case DESCRIPTION = 'description';
}